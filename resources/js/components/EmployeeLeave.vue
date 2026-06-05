<template>
  <div>
    <b-card>
      <div class="row">
        <div class="col-12">
          <div class="row">
            <div class="col-12">
              <b-button
                v-if="dataEmpLeaves.data.length > 0"
                size="sm"
                class="float-right"
                v-b-modal.modal-form-employee-leave
                variant="primary"
                @click="itemClicked = null"
                ><i class="fa fa-plus"></i
              ></b-button>
              <h1 class="h3 mb-0 text-gray-800">Employee Leave Draft</h1>
            </div>
          </div>
          <div class="col-lg-3 col-xs-12 mt-3">
            <search v-model="form.search" @reset="reset" />
          </div>
          <!-- table news -->
          <div class="table-responsive">
            <table class="table table-hover mt-4">
              <thead class="table-dark">
                <tr>
                  <th scope="col">#</th>
                  <th
                    v-if="['admin', 'super'].includes(userinfo.roles)"
                    scope="col"
                  >
                    Employee
                  </th>
                  <th scope="col">Leave Type</th>
                  <th scope="col">Code</th>
                  <th scope="col">Created At</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(item, index) in dataEmpLeaves.data" :key="item.id">
                  <th scope="row">
                    {{
                      (filters.page !== undefined ? filters.page - 1 : 1 - 1) *
                        perPage +
                      index +
                      1
                    }}
                  </th>
                  <!-- <td >
                        {{ index }}
                      </td> -->
                  <td v-if="['admin', 'super'].includes(userinfo.roles)">
                    {{ item.employee }}
                  </td>
                  <td>{{ item.leave_type.name }}</td>
                  <td>{{ item.dleave.code }}</td>
                  <td>
                    {{ item.dleave.created_at | moment("DD/MM/YY,hh:mm a") }}
                  </td>
                  <td>
                    <b-button-group size="sm">
                      <b-button
                        variant="outline-danger"
                        v-b-modal.modal-form-employee-leave
                        v-b-tooltip.hover
                        title="Edit"
                        @click="idItemLeaveClicked = index"
                        ><i class="fa fa-edit" aria-hidden="true"></i
                      ></b-button>
                      <b-button
                        variant="outline-primary"
                        v-b-tooltip.hover
                        title="Submit"
                        @click="actionSubmit(item)"
                        ><i class="fa fa-paper-plane" aria-hidden="true"></i
                      ></b-button>
                    </b-button-group>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <Pagination :links="dataEmpLeaves.links" />
        </div>
      </div>
    </b-card>
    <modal-form-employee-leave
      :indexLeave="idItemLeaveClicked"
      :dataLeaves="dataLeaves"
    />
  </div>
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
import ModalFormEmployeeLeave from "@/components/ModalFormEmployeeLeave.vue";

export default {
  props: [
    "dataLeaves",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "filters",
    // "perPage",
    // "__create",
    // "__edit",
    // "__show",
    // "__presence",
    // "__destroy",
    "__index",
    // "__importexcel",
  ],
  metaInfo: { title: "Employee Leave" },
  data() {
    return {
      dataEmpLeaves: [],
      //   ],
      idItemLeaveClicked: null,
      modalTitle: "",
      roles: this.$page.userinfo.roles,
      form: {
        search: this.filters.search,
      },
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Pagination,
    Search,
    ModalFormEmployeeLeave,
  },
  created() {
    this.dataEmpLeaves = { ...this.dataLeaves };
  },
  methods: {
    formatDate(date) {
      return new Date(date).toLocaleDateString("en-us", {
        weekday: "long",
        year: "numeric",
        month: "short",
        day: "numeric",
      });
    },
    actionSubmit(item) {
      console.log("success", item);
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
  },
  watch: {
    "form.search": {
      handler: throttle(function () {
        let query = pickBy(this.form);
        this.$inertia.replace(
          this.route(
            this.__index,
            Object.keys(query).length ? query : { remember: "forget" }
          )
        );
      }, 150),
      deep: true,
    },
  },
};
</script>
<style scoped>
.btn-file {
  position: relative;
  overflow: hidden;
}
.btn-file input[type="file"] {
  position: absolute;
  top: 0;
  right: 0;
  min-width: 100%;
  min-height: 100%;
  font-size: 100px;
  text-align: right;
  filter: alpha(opacity=0);
  opacity: 0;
  outline: none;
  cursor: inherit;
  display: block;
}
</style>
