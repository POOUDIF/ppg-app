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
              v-b-modal.modal-employee-education
              variant="primary"
              ><i class="fa fa-plus"></i
            ></b-button>
          </b-overlay>
          <h5>{{ translations_emp.education }}</h5>
          <hr />
          <table
            v-if="dataEducations.length > 0"
            class="table table-stripped table-bordered"
          >
            <thead class="thead-dark">
              <tr>
                <th scope="col">{{ translations_emp.title }}</th>
                <th scope="col">{{ translations_emp.period }}</th>
                <th scope="col">{{ translations_emp.score }}</th>
                <th scope="col">{{ translations_emp.desc }}</th>
                <th v-if="canAction">{{ translations_emp.action }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in dataEducations" :key="item.id">
                <td v-if="isFormEducationEdited && activeIndex == index">
                  <b-form-select
                    :placeholder="translations_emp.placeholder_title"
                    :options="options"
                    v-model="activeItemEducation.title"
                    :state="errors.title ? false : null"
                  >
                  </b-form-select>
                  <b-form-invalid-feedback v-if="errors.title">
                    {{ errors.title[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ toUpperCase(item.title) }}</td>
                <td v-if="isFormEducationEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="period"
                    v-model="activeItemEducation.period"
                    :state="errors.period ? false : null"
                    placeholder="ex: 2019-2022"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.period">
                    {{ errors.period[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.period }}</td>
                <td v-if="isFormEducationEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="number"
                    step="0.01"
                    name="score"
                    v-model="activeItemEducation.score"
                    :state="errors.score ? false : null"
                    placeholder="ex: 4.00 or 100.00"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.score">
                    {{ errors.score[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.score }}</td>
                <td v-if="isFormEducationEdited && activeIndex == index">
                  <b-form-textarea
                    id="input-title"
                    type="text"
                    name="description"
                    v-model="activeItemEducation.desc"
                    :state="errors.desc ? false : null"
                    :placeholder="translations_emp.desc"
                    rows="3"
                    max-rows="6"
                    trim
                  ></b-form-textarea>
                  <b-form-invalid-feedback v-if="errors.desc">
                    {{ errors.desc[0] }}
                  </b-form-invalid-feedback>
                </td>

                <td v-else>{{ item.desc }}</td>
                <td v-if="canAction">
                  <div v-if="isFormEducationEdited && activeIndex == index">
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
    <modal-form-education
      :id_employee="id_employee"
      :url="url_add_data_education"
      @onSuccess="handledOnSuccess"
    />
  </div>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormEducation from "@/components/ModalFormEducation";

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
      dataEducations: [],
      isSubmitBusy: false,
      isFormEducationEdited: false,
      activeItemEducation: {},
      activeIndex: null,
      loading: true,
      errors: {},
      options: [
        {
          value: null,
          text: this.$page.translations_emp.placeholder_title,
        },
        { value: "s3", text: "S3" },
        { value: "s2", text: "S2" },
        { value: "s1/d4", text: "S1/D4" },
        { value: "d3", text: "D3" },
        { value: "sma", text: "SMA" },
        { value: "smp", text: "SMP" },
        { value: "sd", text: "SD" },
      ],
      translations_emp: this.$page.translations_emp,
      url_data_education: "employee.education.index",
      url_update_data_education: "employee.education.update",
      url_delete_data_education: "employee.education.destroy",
      url_add_data_education: "employee.education.store",
    };
  },
  created() {
    this.url_data_education = !this.isAdmin
      ? "profile.education.index"
      : "employee.education.index";
    this.url_update_data_education = !this.isAdmin
      ? "profile.education.update"
      : "employee.education.update";
    this.url_delete_data_education = !this.isAdmin
      ? "profile.education.destroy"
      : "employee.education.destroy";
    this.url_add_data_education = !this.isAdmin
      ? "profile.education.store"
      : "employee.education.store";
  },
  mounted() {
    this.getData();
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormEducation,
  },
  methods: {
    getData() {
      Promise.all([this.getDataEducation()]).then((results) => {
        this.loading = false;
        this.dataEducations = results[0].data;
      });
    },
    getDataEducation: async function () {
      return axios.get(route(this.url_data_education, this.id_employee));
    },
    handledOnSuccess(education) {
      this.dataEducations = [...this.dataEducations, education];
    },

    actionEdit(index, id) {
      this.activeIndex = index;
      this.isFormEducationEdited = true;
      this.activeItemEducation = { ...this.dataEducations[index] };
    },

    submitUpdate(id) {
      //   let param = !this.isAdmin ? id : [this.id_employee, id];
      axios
        .put(
          route(this.url_update_data_education, id),
          this.activeItemEducation
        )
        .then((response) => {
          this.errors = {};
          this.dataEducations = _.map(this.dataEducations, (item) => {
            if (item.id === this.activeItemEducation.id) {
              item = { ...this.activeItemEducation };
            }
            return item;
          });
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
          }

          this.activeItemEducation = {};

          this.isFormEducationEdited = false;
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            // this.isModalFormBusy = false;
          }
        });
    },

    actionCancel() {
      this.activeItemEducation = {};
      this.isFormEducationEdited = false;
    },
    actionDelete(idData) {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_emp.msg_delete_edu,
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
        .delete(route(this.url_delete_data_education, id))
        .then((response) => {
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
            this.dataEducations = _.filter(
              this.dataEducations,
              (item) => item.id != id
            );
          }
        });
    },
    toUpperCase(str) {
      return str.toUpperCase();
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

