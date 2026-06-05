<template>
  <div>
    <b-overlay
      :show="isSubmitBusy"
      opacity="0.6"
      spinner-small
      spinner-variant="primary"
    >
      <b-row class="m-auto mb-2">
        <b-col class="my-4 p-0 table-responsive">
          <b-overlay
            :show="isSubmitBusy"
            opacity="0.6"
            spinner-small
            spinner-variant="primary"
          >
            <b-button
              v-if="canCreate"
              size="sm"
              class="float-right"
              v-b-modal.modal-form-emp-contract
              variant="primary"
              ><i class="fa fa-plus"></i
            ></b-button>
          </b-overlay>
          <h5>{{ translations_emp.emp_contract }}</h5>
          <hr />
          <table
            v-if="dataContracts.length > 0"
            class="table table-stripped table-bordered"
          >
            <thead class="thead-dark">
              <tr>
                <th scope="col">{{ translations_emp.start_contract }}</th>
                <th scope="col">{{ translations_emp.end_contract }}</th>
                <th v-if="canAction">{{ translations_emp.action }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in dataContracts" :key="item.id">
                <td v-if="isFormContractEdited && activeIndex == index">
                  <b-input-group>
                    <date-picker
                      v-model="activeItemContract.start_contract"
                      :input-class="
                        !errors.start_contract
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :placeholder="translations_emp.placeholder_date"
                      valueType="format"
                      style="width: 700px"
                    ></date-picker>
                  </b-input-group>
                  <b-form-invalid-feedback v-if="errors.start_contract">
                    {{ errors.start_contract[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.start_contract | moment("DD/MM/YYYY") }}</td>
                <td v-if="isFormContractEdited && activeIndex == index">
                  <b-input-group>
                    <date-picker
                      v-model="activeItemContract.end_contract"
                      :input-class="
                        !errors.end_contract
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :placeholder="translations_emp.placeholder_date"
                      valueType="format"
                      style="width: 700px"
                    ></date-picker>
                  </b-input-group>
                  <b-form-invalid-feedback v-if="errors.end_contract">
                    {{ errors.end_contract[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.end_contract | moment("DD/MM/YYYY") }}</td>
                <td v-if="canAction">
                  <div v-if="isFormContractEdited && activeIndex == index">
                    <b-button-group size="sm" class="float-right">
                      <b-button variant="primary" @click="submitUpdate(item.id)"
                        >{{ translations_emp.save }}</b-button
                      >
                      <b-button variant="secondary" @click="actionCancel"
                        >{{ translations_emp.cancel }}</b-button
                      >
                    </b-button-group>
                  </div>
                  <div v-else>
                    <b-button-group size="sm" class="float-right">
                      <b-button
                        variant="primary"
                        v-b-tooltip.hover
                        :title="translations_emp.edit"
                        @click="actionEdit(index, item.id)"
                        ><i class="fa fa-edit"></i
                      ></b-button>
                      <b-button
                        variant="secondary"
                        v-b-tooltip.hover
                        :title="translations_emp.delete"
                        @click="actionDelete(item.id)"
                        ><i class="fa fa-trash"></i
                      ></b-button>
                    </b-button-group>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
          <b-skeleton-table
            :rows="1"
            :columns="2"
            :table-props="{ bordered: false, striped: true }"
            v-if="loading"
          ></b-skeleton-table>
        </b-col>
      </b-row>
    </b-overlay>
    <!-- </b-card> -->
    <modal-form-employee-contract
      :id_employee="id_employee"
      :url="url_add_data_contract"
      @onSuccess="handledOnSuccess"
    />
  </div>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormEmployeeContract from "@/components/ModalFormEmployeeContract";

export default {
  props: {
    id_employee: {
      type: Number,
      required: true,
    },
    isAdmin: {
      type: Boolean,
      default: true,
    },
    canCreate: {
      type: Boolean,
      default: false,
    },
    canAction: {
      type: Boolean,
      default: false,
    },
  },
  metaInfo: { title: "Admin Employee" },
  data() {
    return {
      itemClicked: null,
      dataContracts: [],
      isSubmitBusy: false,
      isFormContractEdited: false,
      activeItemContract: {},
      activeIndex: null,
      loading: true,
      errors: {},
      translations_emp: this.$page.translations_emp,
      url_data_contract: "employee.contract.index",
      url_update_data_contract: "employee.contract.update",
      url_delete_data_contract: "employee.contract.destroy",
      url_add_data_contract: "employee.contract.store",
    };
  },
  created() {
    this.url_data_contract = !this.isAdmin
      ? "profile.contract.index"
      : "employee.contract.index";
    this.url_update_data_contract = !this.isAdmin
      ? "profile.contract.update"
      : "employee.contract.update";
    this.url_delete_data_contract = !this.isAdmin
      ? "profile.contract.destroy"
      : "employee.contract.destroy";
    this.url_add_data_contract = !this.isAdmin
      ? "profile.contract.store"
      : "employee.contract.store";
  },
  mounted() {
    this.getData();
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormEmployeeContract,
  },
  methods: {
    getData() {
      Promise.all([this.getDataContract()]).then((results) => {
        this.loading = false;
        this.dataContracts = results[0].data;
      });
    },
    getDataContract: async function () {
      return axios.get(route(this.url_data_contract, this.id_employee));
    },
    handledOnSuccess(contract) {
      this.dataContracts = [...this.dataContracts, contract];
    },

    actionEdit(index, id) {
      this.activeIndex = index;
      this.isFormContractEdited = true;
      this.activeItemContract = { ...this.dataContracts[index] };
    },

    submitUpdate(id) {
      //   let param = !this.isAdmin ? id : [this.id_employee, id];
      axios
        .put(route(this.url_update_data_contract, id), this.activeItemContract)
        .then((response) => {
          this.errors = {};
          this.dataContracts = _.map(this.dataContracts, (item) => {
            if (item.id === this.activeItemContract.id) {
              item = { ...this.activeItemContract };
            }
            return item;
          });
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
          }

          this.activeItemContract = {};

          this.isFormContractEdited = false;
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            // this.isModalFormBusy = false;
          }
        });
    },

    actionCancel() {
      this.activeItemContract = {};
      this.isFormContractEdited = false;
    },
    actionDelete(idData) {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_emp.msg_delete_ctr,
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: this.translations_emp.yes,
            cancelTitle: this.translations_emp.no,
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true,
          }
        )
        .then((value) => value && this.submitDelete(idData))
        .catch((err) => {
          // An error occurred
        });
    },
    submitDelete(id) {
      //   let param = !this.isAdmin ? id : [this.id_employee, id];
      axios
        .delete(route(this.url_delete_data_contract, id))
        .then((response) => {
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
            this.dataContracts = _.filter(
              this.dataContracts,
              (item) => item.id != id
            );
          }
        });
    },
    toCapitalize(str) {
      return str.charAt(0).toUpperCase() + str.slice(1);
    },
  },
};
</script>
<style scoped>
.table td.fit,
.table th.fit {
  white-space: nowrap;
  width: 1%;
}
</style>
