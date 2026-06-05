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
              v-b-modal.modal-form-achievement
              variant="primary"
              ><i class="fa fa-plus"></i
            ></b-button>
          </b-overlay>
          <h5>{{ translations_emp.achievement }}</h5>
          <hr />
          <table
            v-if="dataAchievements.length > 0"
            class="table table-stripped table-bordered"
          >
            <thead class="thead-dark">
              <tr>
                <th scope="col">{{ translations_emp.title_achieve }}</th>
                <th scope="col">{{ translations_emp.desc }}</th>
                <th v-if="canAction">{{ translations_emp.action }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in dataAchievements" :key="item.id">
                <td v-if="isFormAchievementEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="title"
                    v-model="activeItemAchievement.title"
                    :state="errors.title ? false : null"
                    :placeholder="translations_emp.title_achieve"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.title">
                    {{ errors.title[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.title }}</td>
                <td v-if="isFormAchievementEdited && activeIndex == index">
                  <b-form-textarea
                    id="input-title"
                    type="text"
                    name="description"
                    v-model="activeItemAchievement.desc"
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
                  <div v-if="isFormAchievementEdited && activeIndex == index">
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
    <modal-form-achievement
      :id_employee="id_employee"
      :url="url_add_data_achievement"
      @onSuccess="handledOnSuccess"
    />
  </div>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormAchievement from "@/components/ModalFormAchievement";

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
      loading: true,
      itemClicked: null,
      dataAchievements: [],
      isSubmitBusy: false,
      isFormAchievementEdited: false,
      activeItemAchievement: {},
      activeIndex: null,
      errors: {},
      translations_emp: this.$page.translations_emp,
      url_data_achievement: "employee.achievement.index",
      url_update_data_achievement: "employee.achievement.update",
      url_delete_data_achievement: "employee.achievement.destroy",
      url_add_data_achievement: "employee.achievement.store",
    };
  },
  created() {
    this.url_data_achievement = !this.isAdmin
      ? "profile.achievement.index"
      : "employee.achievement.index";
    this.url_update_data_achievement = !this.isAdmin
      ? "profile.achievement.update"
      : "employee.achievement.update";
    this.url_delete_data_achievement = !this.isAdmin
      ? "profile.achievement.destroy"
      : "employee.achievement.destroy";
    this.url_add_data_achievement = !this.isAdmin
      ? "profile.achievement.store"
      : "employee.achievement.store";
  },
  mounted() {
    this.getData();
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormAchievement,
  },
  methods: {
    getData() {
      Promise.all([this.getDataAchievement()]).then((results) => {
        this.loading = false;
        this.dataAchievements = results[0].data;
      });
    },
    getDataAchievement: async function () {
      return axios.get(route(this.url_data_achievement, this.id_employee));
    },
    handledOnSuccess(achievement) {
      this.dataAchievements = [...this.dataAchievements, achievement];
    },

    actionEdit(index, id) {
      this.activeIndex = index;
      this.isFormAchievementEdited = true;
      this.activeItemAchievement = { ...this.dataAchievements[index] };
    },

    submitUpdate(id) {
      axios
        .put(
          route(this.url_update_data_achievement, id),
          this.activeItemAchievement
        )
        .then((response) => {
          this.errors = {};
          this.dataAchievements = _.map(this.dataAchievements, (item) => {
            if (item.id === this.activeItemAchievement.id) {
              item = { ...this.activeItemAchievement };
            }
            return item;
          });
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
          }

          this.activeItemAchievement = {};

          this.isFormAchievementEdited = false;
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            // this.isModalFormBusy = false;
          }
        });
    },

    actionCancel() {
      this.activeItemAchievement = {};
      this.isFormAchievementEdited = false;
    },
    actionDelete(idData) {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_emp.msg_delete.achieve,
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
      axios
        .delete(route(this.url_delete_data_achievement, id))
        .then((response) => {
          if (response.data.message) {
            this.pageFlashes.message = response.data.message;
            this.dataAchievements = _.filter(
              this.dataAchievements,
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

