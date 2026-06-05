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
              v-b-modal.modal-form-experience
              variant="primary"
              ><i class="fa fa-plus"></i
            ></b-button>
          </b-overlay>
          <h5>{{ translations_emp.work_exp }}</h5>
          <hr />
          <table
            v-if="dataExperiences.length > 0"
            class="table table-stripped table-bordered"
          >
            <thead class="thead-dark">
              <tr>
                <th scope="col">{{ translations_emp.position }}</th>
                <th scope="col">{{ translations_emp.company }}</th>
                <th scope="col">{{ translations_emp.period }}</th>
                <th scope="col">{{ translations_emp.desc }}</th>
                <th v-if="canAction">{{ translations_emp.action }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in dataExperiences" :key="item.id">
                <td v-if="isFormExperienceEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="position"
                    v-model="activeItemExperience.position"
                    :state="errors.position ? false : null"
                    :placeholder="translations_emp.position"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.position">
                    {{ errors.position[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.position }}</td>
                <td v-if="isFormExperienceEdited && activeIndex == index">
                  <b-form-input
                    type="text"
                    v-model="activeItemExperience.company_name"
                    :state="errors.company_name ? false : null"
                    :placeholder="translations_emp.company"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.company_name">
                    {{ errors.company_name[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.company_name }}</td>
                <td v-if="isFormExperienceEdited && activeIndex == index">
                  <b-form-input
                    type="text"
                    v-model="activeItemExperience.period"
                    :state="errors.period ? false : null"
                    placeholder="ex: 2021-2022"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.period">
                    {{ errors.period[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.period }}</td>
                <td v-if="isFormExperienceEdited && activeIndex == index">
                  <b-form-textarea
                    id="input-title"
                    type="text"
                    name="description"
                    v-model="activeItemExperience.desc"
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
                  <div v-if="isFormExperienceEdited && activeIndex == index">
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
                        title="Edit"
                        @click="actionEdit(index, item.id)"
                        ><i class="fa fa-edit"></i
                      ></b-button>
                      <b-button
                        variant="secondary"
                        v-b-tooltip.hover
                        title="Delete"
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
    <modal-form-experience
      :id_employee="id_employee"
      :url="url_add_data_experience"
      @onSuccess="handledOnSuccess"
    />
  </div>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormExperience from "@/components/ModalFormExperience";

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
      dataExperiences: [],
      isSubmitBusy: false,
      isFormExperienceEdited: false,
      activeItemExperience: {},
      activeIndex: null,
      loading: true,
      errors: {},
      translations_emp: this.$page.translations_emp,
      url_data_experience: "employee.experience.index",
      url_update_data_experience: "employee.experience.update",
      url_delete_data_experience: "employee.experience.destroy",
      url_add_data_experience: "employee.experience.store",
    };
  },
  created() {
    this.url_data_experience = !this.isAdmin
      ? "profile.experience.index"
      : "employee.experience.index";
    this.url_update_data_experience = !this.isAdmin
      ? "profile.experience.update"
      : "employee.experience.update";
    this.url_delete_data_experience = !this.isAdmin
      ? "profile.experience.destroy"
      : "employee.experience.destroy";
    this.url_add_data_experience = !this.isAdmin
      ? "profile.experience.store"
      : "employee.experience.store";
  },
  mounted() {
    this.getData();
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormExperience,
  },
  methods: {
    getData() {
      Promise.all([this.getDataExperience()]).then((results) => {
        this.loading = false;
        this.dataExperiences = results[0].data;
      });
    },
    getDataExperience: async function () {
      return axios.get(route(this.url_data_experience, this.id_employee));
    },
    handledOnSuccess(experience) {
      this.dataExperiences = [...this.dataExperiences, experience];
    },

    actionEdit(index, id) {
      this.activeIndex = index;
      this.isFormExperienceEdited = true;
      this.activeItemExperience = { ...this.dataExperiences[index] };
    },

    submitUpdate(id) {
      //   let param = !this.isAdmin ? id : [this.id_employee, id];
      axios
        .put(
          route(this.url_update_data_experience, id),
          this.activeItemExperience
        )
        .then((response) => {
          this.errors = {};
          this.dataExperiences = _.map(this.dataExperiences, (item) => {
            if (item.id === this.activeItemExperience.id) {
              item = { ...this.activeItemExperience };
            }
            return item;
          });
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
          }

          this.activeItemExperience = {};

          this.isFormExperienceEdited = false;
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            // this.isModalFormBusy = false;
          }
        });
    },

    actionCancel() {
      this.activeItemExperience = {};
      this.isFormExperienceEdited = false;
    },
    actionDelete(idData) {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_emp.msg_delete_work,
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
        .delete(route(this.url_delete_data_experience, id))
        .then((response) => {
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
            this.dataExperiences = _.filter(
              this.dataExperiences,
              (item) => item.id != id
            );
          }
        });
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

