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
            :show="isSubmitBusy"
            opacity="0.6"
            spinner-small
            spinner-variant="primary"
          >
            <b-button
              v-if="canCreate"
              size="sm"
              class="float-right"
              v-b-modal.modal-form-depedent
              variant="primary"
              ><i class="fa fa-plus"></i
            ></b-button>
          </b-overlay>
          <h5>{{ translations_emp.family }}</h5>
          <hr />
          <table
            v-if="dataDepedents.length > 0"
            class="table table-stripped table-bordered"
          >
            <thead class="thead-dark">
              <tr>
                <th scope="col">{{ translations_emp.name }}</th>
                <th scope="col">{{ translations_emp.relation }}</th>
                <th scope="col">{{ translations_emp.birth_date }}</th>
                <th v-if="canAction">{{ translations_emp.action }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in dataDepedents" :key="item.id">
                <td v-if="isFormDepedentEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="name"
                    v-model="activeItemDepedent.name"
                    :state="errors.name ? false : null"
                    :placeholder="translations_emp.name"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.name">
                    {{ errors.name[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.name }}</td>
                <td v-if="isFormDepedentEdited && activeIndex == index">
                  <b-form-select
                    :placeholder="translations_emp.placeholder_relation"
                    :options="options"
                    v-model="activeItemDepedent.rel"
                    :state="errors.rel ? false : null"
                  >
                  </b-form-select>
                  <b-form-invalid-feedback v-if="errors.rel">
                    {{ errors.rel[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ toCapitalize(item.rel) }}</td>
                <td v-if="isFormDepedentEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="date"
                    name="date_birth"
                    v-model="activeItemDepedent.date_birth"
                    :state="errors.date_birth ? false : null"
                    placeholder="YYYY-MM-DD"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.date_birth">
                    {{ errors.date_birth[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.date_birth | moment("DD/MM/YYYY") }}</td>
                <td v-if="canAction">
                  <div v-if="isFormDepedentEdited && activeIndex == index">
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
    <modal-form-depedent
      :id_employee="id_employee"
      :url="url_add_data_depedent"
      @onSuccess="handledOnSuccess"
    />
  </div>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormDepedent from "@/components/ModalFormDepedent";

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
      dataDepedents: [],
      isSubmitBusy: false,
      isFormDepedentEdited: false,
      activeItemDepedent: {},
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
      url_data_depedent: "employee.depedent.index",
      url_update_data_depedent: "employee.depedent.update",
      url_delete_data_depedent: "employee.depedent.destroy",
      url_add_data_depedent: "employee.depedent.store",
    };
  },
  created() {
    this.url_data_depedent = !this.isAdmin
      ? "profile.depedent.index"
      : "employee.depedent.index";
    this.url_update_data_depedent = !this.isAdmin
      ? "profile.depedent.update"
      : "employee.depedent.update";
    this.url_delete_data_depedent = !this.isAdmin
      ? "profile.depedent.destroy"
      : "employee.depedent.destroy";
    this.url_add_data_depedent = !this.isAdmin
      ? "profile.depedent.store"
      : "employee.depedent.store";
  },
  mounted() {
    this.getData();
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormDepedent,
  },
  methods: {
    getData() {
      Promise.all([this.getDataDepedent()]).then((results) => {
        this.loading = false;
        this.dataDepedents = results[0].data;
      });
    },
    getDataDepedent: async function () {
      return axios.get(route(this.url_data_depedent, this.id_employee));
    },
    handledOnSuccess(depedent) {
      this.dataDepedents = [...this.dataDepedents, depedent];
    },

    actionEdit(index, id) {
      this.activeIndex = index;
      this.isFormDepedentEdited = true;
      this.activeItemDepedent = { ...this.dataDepedents[index] };
    },

    submitUpdate(id) {
      //   let param = !this.isAdmin ? id : [this.id_employee, id];
      axios
        .put(route(this.url_update_data_depedent, id), this.activeItemDepedent)
        .then((response) => {
          this.errors = {};
          this.dataDepedents = _.map(this.dataDepedents, (item) => {
            if (item.id === this.activeItemDepedent.id) {
              item = { ...this.activeItemDepedent };
            }
            return item;
          });
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
          }

          this.activeItemDepedent = {};

          this.isFormDepedentEdited = false;
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            // this.isModalFormBusy = false;
          }
        });
    },

    actionCancel() {
      this.activeItemDepedent = {};
      this.isFormDepedentEdited = false;
    },
    actionDelete(idData) {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_emp.msg_delete_fam,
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
        .delete(route(this.url_delete_data_depedent, id))
        .then((response) => {
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
            this.dataDepedents = _.filter(
              this.dataDepedents,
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

