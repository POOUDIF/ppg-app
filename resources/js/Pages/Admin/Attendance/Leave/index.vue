<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Reference Annual Leave Period</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <div>
          <b-card>
            <keep-alive>
              <div class="row">
                <div class="col-12">
                  <div class="row">
                    <div class="col-12">
                      <b-button
                        size="sm"
                        class="float-right"
                        v-b-modal.modal-form-annual-period
                        variant="primary"
                        @click="itemClicked = null"
                        ><i class="fa fa-plus"></i
                      ></b-button>
                    </div>
                  </div>
                  <div class="col-lg-3 col-xs-12 mt-3">
                    <search v-model="form.search" @reset="reset" />
                  </div>
                  <div
                    :class="isMobileDevice() ? '' : 'col-sm-2 col-xs-12 p-0'"
                  >
                    <FilterYear
                      :dataYears="dataYears"
                      v-model="form.selectedYear"
                      @change="changeSelected"
                    />
                  </div>
                  <div class="table-responsive">
                    <table class="table mt-4">
                      <thead>
                        <tr>
                          <th scope="col">#</th>
                          <th scope="col">
                            <th-item-sort
                              title="Name"
                              itemkey="name"
                              :sort="sort"
                              :sortdir="sortdir"
                              @sort:clicked="actionSortClicked"
                            />
                          </th>
                          <th scope="col">
                            <th-item-sort
                              title="Year Period"
                              itemkey="year"
                              :sort="sort"
                              :sortdir="sortdir"
                              @sort:clicked="actionSortClicked"
                            />
                          </th>
                          <th scope="col">
                            <th-item-sort
                              title="Start Date"
                              itemkey="start_date"
                              :sort="sort"
                              :sortdir="sortdir"
                              @sort:clicked="actionSortClicked"
                            />
                          </th>
                          <th scope="col">
                            <th-item-sort
                              title="Expired Date"
                              itemkey="expired_date"
                              :sort="sort"
                              :sortdir="sortdir"
                              @sort:clicked="actionSortClicked"
                            />
                          </th>
                          <th scope="col" class="text-primary">Action</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr
                          v-for="(item, index) in dataRefAnnualPeriod.data"
                          :key="item.id"
                        >
                          <th scope="row">
                            {{
                              (filters.page !== undefined
                                ? filters.page - 1
                                : 1 - 1) *
                                perPage +
                              index +
                              1
                            }}
                          </th>
                          <td>
                            {{ item.name }}
                          </td>
                          <td>
                            {{ item.year }}
                          </td>
                          <td>
                            {{ item.start_date | moment("DD/MM/YYYY") }}
                          </td>
                          <td>
                            {{ item.expired_date | moment("DD/MM/YYYY") }}
                          </td>
                          <td>
                            <b-button-group size="sm">
                              <b-button
                                v-b-modal.modal-form-annual-period
                                variant="primary"
                                @click="itemClicked = index"
                                ><i class="fa fa-edit" aria-hidden="true"></i
                              ></b-button>
                              <b-button
                                href="#"
                                variant="danger"
                                @click="showMsgBoxDelete(item.id)"
                                ><i
                                  class="fa fa-trash-alt"
                                  aria-hidden="true"
                                ></i
                              ></b-button>
                            </b-button-group>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                  <Pagination :links="dataRefAnnualPeriod.links" />
                </div>
              </div>
            </keep-alive>
          </b-card>
        </div>
      </div>
    </div>
    <modal-form-ref-annual-period
      :indexRefLeave="itemClicked"
      :errors="errors"
    />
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
import ModalFormRefAnnualPeriod from "@/components/ModalFormRefAnnualPeriod.vue";
import FilterYear from "@/components/FilterYear.vue";

export default {
  props: [
    "meta",
    "flash",
    "breadcrumbItems",
    "dataRefAnnualPeriod",
    "dataYears",
    "currentSort",
    "currentSortDir",
    "userinfo",
    "filters",
    "perPage",
    "errors",
  ],
  metaInfo: { title: "Reference Annual Leave Period" },
  data() {
    return {
      itemClicked: null,
      form: {
        search: this.filters.search,
        selectedYear: this.filters.selectedYear,
      },
      sort: null,
      sortdir: null,
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    ModalFormRefAnnualPeriod,
    FilterYear,
  },
  mounted() {
    this.sort = this.currentSort;
    this.sortdir = this.currentSortDir;
  },
  methods: {
    changeSelected(year) {
      this.form.selectedYear = year;
    },
    submitDelete(id) {
      this.$inertia.delete(route("attendance.leave.destroy", id));
    },
    showMsgBoxDelete: function (id) {
      this.$bvModal
        .msgBoxConfirm(
          "Please confirm that you want to delete this leave type.",
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: "YES",
            cancelTitle: "NO",
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          }
        )
        .then((value) => {
          value && this.submitDelete(id);
        })
        .catch((err) => {
          // An error occurred
        });
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
    actionSortClicked(objsort) {
      this.sort = objsort.sort;
      this.sortdir = objsort.sortdir;
      let search = this.form.search;
      let query = search ? { ...objsort, search } : { ...objsort };
      this.$inertia.replace(
        this.route("attendance.leave.index", _.omitBy(query, _.isEmpty))
      );
    },
  },
  watch: {
    form: {
      handler: throttle(function () {
        let query = this.form.search;
        let year = this.form.selectedYear;

        this.$inertia.replace(
          this.route(
            "attendance.leave.index",
            query
              ? { search: query, selectedYear: year }
              : { selectedYear: year, remember: "forget" }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
