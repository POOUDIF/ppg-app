<template>
  <div>
    <!-- <b-card class="mb-2"> -->
    <!-- <b-row> </b-row> -->
    <b-overlay
      :show="isSubmitBusy"
      opacity="0.6"
      spinner-small
      spinner-variant="primary"
    >
      <b-row class="m-auto mb-2">
        <b-col class="my-4 p-0 table-responsive">
          <b-overlay
            v-if="canCreate"
            :show="isSubmitBusy"
            opacity="0.6"
            spinner-small
            spinner-variant="primary"
          >
            <b-button
              size="sm"
              class="float-right"
              v-b-modal.modal-emergency-contact
              variant="primary"
              ><i class="fa fa-plus"></i
            ></b-button>
          </b-overlay>
          <h5>{{ translations_emp.emergency_contact }}</h5>
          <hr />
          <table
            v-if="dataEmergencies.length > 0"
            class="table table-stripped table-bordered"
          >
            <thead class="thead-dark">
              <tr>
                <th scope="col">{{ translations_emp.name }}</th>
                <th scope="col">{{ translations_emp.phone }}</th>
                <th scope="col">{{ translations_emp.relation }}</th>
                <th scope="col">{{ translations_emp.address }}</th>
                <th v-if="canAction">{{ translations_emp.action }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in dataEmergencies" :key="item.id">
                <td v-if="isFormEmergencyEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="name"
                    :invalid-feedback="errors.name ? errors.name[0] : ''"
                    :state="errors.name ? false : null"
                    v-model="activeItemEmergency.name"
                    placeholder="Name"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.name">
                    {{ errors.name[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.name }}</td>
                <td v-if="isFormEmergencyEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="contact"
                    v-model="activeItemEmergency.contact"
                    :state="errors.contact ? false : null"
                    placeholder="Contact"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.contact">
                    {{ errors.contact[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.contact }}</td>
                <td v-if="isFormEmergencyEdited && activeIndex == index">
                  <b-form-select
                    :placeholder="translations_emp.placeholder_relation"
                    :options="options"
                    v-model="activeItemEmergency.rel"
                    :state="errors.rel ? false : null"
                  >
                  </b-form-select>
                  <b-form-invalid-feedback v-if="errors.rel">
                    {{ errors.rel[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ toCapitalize(item.rel) }}</td>
                <td v-if="isFormEmergencyEdited && activeIndex == index">
                  <b-form-textarea
                    id="input-title"
                    type="text"
                    name="address"
                    v-model="activeItemEmergency.address"
                    :state="errors.address ? false : null"
                    placeholder="address"
                    rows="3"
                    max-rows="6"
                    trim
                  ></b-form-textarea>
                  <b-form-invalid-feedback v-if="errors.address">
                    {{ errors.address[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.address }}</td>
                <td v-if="canAction">
                  <div v-if="isFormEmergencyEdited && activeIndex == index">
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
            <b-skeleton-table
              :rows="1"
              :columns="2"
              :table-props="{ bordered: false, striped: true }"
              v-if="loading"
            ></b-skeleton-table>
          </table>
        </b-col>
      </b-row>
    </b-overlay>
    <!-- </b-card> -->
    <modal-form-emergency
      :id_employee="id_employee"
      :url="url_add_data_emergency"
      @onSuccess="handledOnSuccess"
    />
  </div>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormEmergency from "@/components/ModalFormEmergency";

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
      dataEmergencies: [],
      isSubmitBusy: false,
      isFormEmergencyEdited: false,
      activeItemEmergency: {},
      activeIndex: null,
      loading: true,
      errors: {},
      options: [
        {
          value: null,
          text: this.$page.translations_emp.placeholder_relation,
        },
        { value: "ayah", text: "Ayah" },
        { value: "ibu", text: "Ibu" },
        { value: "suami/istri", text: "Suami/Istri" },
        { value: "anak", text: "Anak" },
        { value: "saudara", text: "Saudara" },
        { value: "lain", text: "Lain" },
      ],
      translations_emp: this.$page.translations_emp,
      url_data_emergency: "employee.emergency.index",
      url_update_data_emergency: "employee.emergency.update",
      url_delete_data_emergency: "employee.emergency.destroy",
      url_add_data_emergency: "employee.emergency.store",
    };
  },
  created() {
    this.url_data_emergency = !this.isAdmin
      ? "profile.emergency.index"
      : "employee.emergency.index";
    this.url_update_data_emergency = !this.isAdmin
      ? "profile.emergency.update"
      : "employee.emergency.update";
    this.url_delete_data_emergency = !this.isAdmin
      ? "profile.emergency.destroy"
      : "employee.emergency.destroy";
    this.url_add_data_emergency = !this.isAdmin
      ? "profile.emergency.store"
      : "employee.emergency.store";
  },
  mounted() {
    this.getData();
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormEmergency,
  },
  methods: {
    getData() {
      Promise.all([this.getDataEmergency()]).then((results) => {
        this.loading = false;
        this.dataEmergencies = results[0].data;
      });
    },
    getDataEmergency: async function () {
      return axios.get(route(this.url_data_emergency, this.id_employee));
    },
    handledOnSuccess(emergency) {
      this.dataEmergencies = [...this.dataEmergencies, emergency];
    },

    actionEdit(index, id) {
      this.activeIndex = index;
      this.isFormEmergencyEdited = true;
      this.activeItemEmergency = { ...this.dataEmergencies[index] };
    },

    submitUpdate(id) {
      //   let param = !this.isAdmin ? id : [this.id_employee, id];
      axios
        .put(
          route(this.url_update_data_emergency, id),
          this.activeItemEmergency
        )
        .then((response) => {
          this.errors = {};
          this.dataEmergencies = _.map(this.dataEmergencies, (item) => {
            if (item.id === this.activeItemEmergency.id) {
              item = { ...this.activeItemEmergency };
            }
            return item;
          });
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
          }

          this.activeItemEmergency = {};

          this.isFormEmergencyEdited = false;
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            // this.isModalFormBusy = false;
          }
        });
    },

    actionCancel() {
      this.activeItemEmergency = {};
      this.isFormEmergencyEdited = false;
    },
    actionDelete(idData) {
      this.$bvModal
        .msgBoxConfirm(this.translations_emp.msg_delete_ect, {
          title: "Please Confirm",
          size: "sm",
          buttonSize: "sm",
          okVariant: "danger",
          okTitle: this.translations_emp.yes,
          cancelTitle: this.translations_emp.no,
          footerClass: "p-2",
          hideHeaderClose: false,
          centered: true,
        })
        .then((value) => value && this.submitDelete(idData))
        .catch((err) => {
          // An error occurred
        });
    },
    submitDelete(id) {
      //   let param = !this.isAdmin ? id : [this.id_employee, id];
      axios
        .delete(route(this.url_delete_data_emergency, id))
        .then((response) => {
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
            this.dataEmergencies = _.filter(
              this.dataEmergencies,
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

