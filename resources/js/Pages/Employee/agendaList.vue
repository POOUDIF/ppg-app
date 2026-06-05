<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_agenda.agenda + " " + translations_agenda.employee }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <!-- GAP-8: Warning banner jika ada HOPES sync yang gagal -->
    <b-alert v-if="hopesFailedCount > 0" show variant="danger" class="mb-3">
      <i class="fa fa-exclamation-triangle mr-2"></i>
      <strong>{{ hopesFailedCount }} sub-agenda</strong> gagal tersinkronisasi ke HOPES.
      Gunakan filter <strong>"HOPES: Failed"</strong> di bawah untuk melihat detail, lalu buka halaman detail untuk re-sync.
    </b-alert>

    <div class="row">
      <div class="col-12">
        <b-card>
          <div
            :class="isMobileDevice() ? 'row mb-3 mt-2' : 'row ml-2 mb-3 mt-2'"
          >
            <div class="col-lg-3 col-xs-12 mx-2">
              <search v-model="form.search" @reset="reset" />
            </div>

            <b-col
              lg="4"
              md="auto"
              :class="isMobileDevice() ? 'mb-2' : 'pl-md-4'"
            >
              <v-select
                label="position_name"
                placeholder="-- Select Position --"
                multiple
                v-model="form.selectedPosition"
                :reduce="(position) => position.id"
                :options="dataPositions"
              ></v-select>
            </b-col>

            <b-col
              lg="4"
              md="auto"
              :class="isMobileDevice() ? 'mb-2' : 'pl-md-4'"
            >
              <v-select
                label="branch_name"
                placeholder="-- Select Branch --"
                multiple
                v-model="form.selectedBranch"
                :reduce="(branch) => branch.id"
                :options="dataBranches"
              ></v-select>
            </b-col>

            <div class="col-lg-3 col-xs-12">
              <date-picker
                v-model="form.searchDate"
                type="date"
                valueType="YYYY-MM-DD"
                range
                :placeholder="translations_agenda.filter_date"
                :clearable="true"
                style="width: 100%"
              ></date-picker>
            </div>

            <!-- GAP-5: Filter status HOPES sync -->
            <b-col lg="3" md="auto" :class="isMobileDevice() ? 'mb-2 mt-2' : 'pl-md-4 mt-2'">
              <b-form-select v-model="form.hopesStatus" :options="hopesStatusOptions"></b-form-select>
            </b-col>
          </div>

          <div>
            <b-table
              :items="employeeAgendas.data"
              :fields="fields"
              striped
              responsive="sm"
              head-variant="dark"
            >
              <template #cell(employee)="row">
                {{
                  row.item.agenda.employee.fullname +
                  " (" +
                  row.item.agenda.employee.position_now.position.position_name +
                  " - " +
                  row.item.agenda.employee.position_now.branch.branch_name +
                  ")"
                }}
              </template>

              <template #cell(title)="row">
                {{ row.item.title }}
                <b-badge v-if="row.item.time_out" variant="success">{{
                  translations_agenda.done
                }}</b-badge>
              </template>

              <template #cell(agenda_date)="row">
                {{ row.item.agenda.agenda_date | moment("dddd, MMMM Do YYYY") }}
              </template>

              <!-- GAP-5: Kolom status HOPES sync -->
              <template #cell(hopes)="row">
                <span v-if="!row.item.ppk" class="text-muted">-</span>
                <b-badge
                  v-else
                  :variant="hopesVariant(row.item.hopes_sync_status)"
                  :title="'PPK: ' + row.item.ppk"
                >
                  {{ row.item.hopes_sync_status || 'unsynced' }}
                </b-badge>
              </template>

              <template #cell(actions)="row">
                <b-button-group size="sm">
                  <b-button
                    :href="route(__detail, row.item.id)"
                    variant="primary"
                    class="position-relative"
                    ><i class="fa fa-search" aria-hidden="true"></i
                    >
                    <span
                      v-if="
                        row.item.latest_comment &&
                        row.item.latest_comment.id_employee !==
                          userinfo.id_employee
                      "
                      class="badge badge-danger badge-dot position-absolute"
                      style="top: 0; right: 0"
                    ></span
                  >
                </b-button>
                </b-button-group>
              </template>
            </b-table>
          </div>

          <Pagination :links="employeeAgendas.links" />
        </b-card>
      </div>
    </div>
  </layout>
</template>
  <script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import Pagination from "@/components/Pagination";
import Search from "@/components/Search";
import throttle from "lodash/throttle";
import pickBy from "lodash/pickBy";
import mapValues from "lodash/mapValues";

export default {
  props: [
    "breadcrumbItems",
    "userinfo",
    "employeeAgendas",
    "perPage",
    "filters",
    "errors",
    "type",
    "translations_agenda",
    "dataPositions",
    "dataBranches",
    "hopesFailedCount",
    "__detail",
  ],
  metaInfo: { title: "Agenda" },
  data() {
    return {
      myLocation: {},
      // GAP-5: Tambah kolom 'hopes' di tabel
      fields: [
        "employee",
        "title",
        "agenda_date",
        { key: "hopes", label: "HOPES Sync", thClass: "text-center", tdClass: "text-center" },
        "actions",
      ],
      // GAP-5: Filter HOPES status
      hopesStatusOptions: [
        { value: null,        text: "-- HOPES Status --" },
        { value: "success",   text: "HOPES: Success" },
        { value: "failed",    text: "HOPES: Failed" },
        { value: "pending",   text: "HOPES: Pending" },
        { value: "unsynced",  text: "HOPES: Belum Sync (has PPK)" },
      ],
      form: {
        search: this.filters.search,
        searchDate: this.filters.searchDate,
        hopesStatus: this.filters.hopesStatus || null,
        selectedPosition: this.filters.selectedPosition
          ? this.filters.selectedPosition.map(Number)
          : [],
        selectedBranch: this.filters.selectedBranch
          ? this.filters.selectedBranch.map(Number)
          : [],
      },
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
  },

  mounted() {
    // this.sort = this.currentSort;
    // this.sortdir = this.currentSortDir;

    moment.locale(this.userinfo.config.locale);
    Promise.all([this.getLocation()]).then((results) => {
      const { lat, lng } = results[0];

      this.myLocation = {
        lat,
        lng,
      };
    });
  },
  methods: {
    reset() {
      this.form = mapValues(this.form, () => null);
    },

    async getLocation() {
      return await this.$getLocation({
        enableHighAccuracy: true,
      });
    },

    // GAP-5: Helper variant badge HOPES
    hopesVariant(status) {
      if (status === 'success') return 'success';
      if (status === 'failed')  return 'danger';
      if (status === 'pending') return 'warning';
      return 'secondary';
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query    = this.form.search;
        let date     = this.form.searchDate;
        let position = this.form.selectedPosition;
        let branch   = this.form.selectedBranch;
        let hopes    = this.form.hopesStatus;
        this.$inertia.replace(
          this.route(
            this.__index,
            pickBy({
              search:           query,
              searchDate:       date,
              selectedPosition: position && position.length ? position : null,
              selectedBranch:   branch && branch.length ? branch : null,
              hopesStatus:      hopes,
            })
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
<style scoped>
.badge-dot {
  width: 10px;
  height: 10px;
  background-color: red;
  border-radius: 50%;
  display: inline-block;
}
</style>
  