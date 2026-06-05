<template>
  <div>
    <b-modal
      id="modal-detail-position-level"
      :title="title"
      hide-footer
      @hidden="onHideModal"
      @shown="getData"
      centered
      size="lg"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <div v-if="item.position && item.position.positions_now.length > 0">
          <b-row>
            <b-col cols="6" class="my-1">
              <div class="d-block dataTables_length">
                <label
                  >Show
                  <b-form-select
                    id="per-page-select"
                    v-model="perPage"
                    :options="pageOptions"
                    class="custom-select custom-select-sm form-control-sm"
                  ></b-form-select>
                  entries</label
                >
              </div>
            </b-col>
            <b-col cols="6" class="my-1">
              <b-input-group class="mb-2" size="sm">
                <b-form-input
                  id="filter-input"
                  v-model="filter"
                  type="search"
                  placeholder="Search"
                ></b-form-input>

                <b-input-group-append>
                  <b-button :disabled="!filter" @click="filter = ''"
                    >Clear</b-button
                  >
                </b-input-group-append>
              </b-input-group>
            </b-col>
          </b-row>
          <b-table
            :items="item.position.positions_now"
            :fields="fields"
            :current-page="currentPage"
            :per-page="perPage"
            :filter="filter"
            :filter-included-fields="filterOn"
            :sort-by.sync="sortBy"
            :sort-desc.sync="sortDesc"
            :sort-direction="sortDirection"
            stacked="md"
            show-empty
            head-variant="dark"
            @filtered="onFiltered"
            id="table-position-detail"
          >
            <template #cell(period)="data">
              <em>
                <span>
                  {{ data.item.year_started | moment("DD MMMM YYYY") }} </span
                >-
                <span
                  v-if="data.item.year_started && data.item.year_finished"
                  >{{ data.item.year_finished | moment("DD MMMM YYYY") }}</span
                >
                <span v-else>now</span>
              </em>
            </template>
            <!-- <template #cell(actions)="row">
              <b-button
                size="sm"
                title="edit position"
                @click="info(row.item, row.index, $event.target)"
                class="mr-1"
              >
                <i class="fas fa-pencil"></i>
              </b-button>
            </template> -->

            <template #row-details="row">
              <b-card>
                <ul>
                  <li v-for="(value, key) in row.item" :key="key">
                    {{ key }}: {{ value }}
                  </li>
                </ul>
              </b-card>
            </template>
          </b-table>
          <b-pagination
            v-model="currentPage"
            :total-rows="totalRows"
            :per-page="perPage"
            class="my-0 float-right"
            aria-controls="table-position-detail"
          ></b-pagination>
          <!-- Info modal -->
          <b-modal
            :id="infoModal.id"
            :title="infoModal.title"
            ok-only
            @hide="resetInfoModal"
          >
            <pre>{{ infoModal.content }}</pre>
          </b-modal>
        </div>
        <b-alert v-else variant="warning" show>
          <div class="d-flex justify-content-between">
            <span class="my-auto">
              There is no employee in this position.
            </span>
            <inertia-link
              :href="route('employee.index')"
              class="btn btn-warning"
              >add employee</inertia-link
            >
          </div>
        </b-alert>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
import { filter } from "lodash";

export default {
  props: {
    id_position: {
      type: Number,
      default: null
    },
    title: {
      type: String,
      default: "#"
    },
    item: {
      type: Object,
      default: () => {
        return {};
      }
    },
    total_rows: {
      type: Number,
      required: true
    }
  },
  data() {
    return {
      isModalFormBusy: false,
      busy: false,
      fields: [
        {
          key: "employee.nik",
          label: "NIK",
          sortable: true,
          sortDirection: "desc"
        },
        { key: "employee.fullname", label: "Fullname", sortable: true },
        {
          key: "branch",
          label: "Branch",
          formatter: (value, key, item) => {
            return value.branch_name;
          },
          sortable: true,
          sortByFormatted: true,
          filterByFormatted: true
        },
        { key: "period", label: "Period" }
        // { key: "actions", label: "Actions" }
      ],
      totalRows: 1,
      currentPage: 1,
      perPage: 5,
      pageOptions: [5, 10, 15, { value: 100, text: "All" }],
      sortBy: "",
      sortDesc: false,
      sortDirection: "asc",
      filter: null,
      filterOn: [],
      infoModal: {
        id: "info-modal",
        title: "",
        content: ""
      }
    };
  },
  computed: {
    sortOptions() {
      // Create an options list from our fields
      return this.fields
        .filter(f => f.sortable)
        .map(f => {
          return { text: f.label, value: f.key };
        });
    }
  },
  methods: {
    getData() {
      this.totalRows = this.total_rows;
    },
    info(item, index, button) {
      this.infoModal.title = `Row index: ${index}`;
      this.infoModal.content = JSON.stringify(item, null, 2);
      this.$root.$emit("bv::show::modal", this.infoModal.id, button);
    },
    resetInfoModal() {
      this.infoModal.title = "";
      this.infoModal.content = "";
    },
    onFiltered(filteredItems) {
      // Trigger pagination to update the number of buttons/pages due to filtering
      this.totalRows = filteredItems.length;
      this.currentPage = 1;
    },
    onHideModal() {
      this.resetModal();
    },
    resetModal() {
      this.filter = null;
    }
  }
};
</script>
<style scoped>
div.dataTables_length select {
  width: auto;
  display: inline-block;
}
</style>
