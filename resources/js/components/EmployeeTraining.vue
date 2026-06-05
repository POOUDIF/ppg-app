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
              v-b-modal.modal-form-training
              variant="primary"
              ><i class="fa fa-plus"></i
            ></b-button>
          </b-overlay>
          <h5>{{ translations_emp.training }}</h5>
          <hr />
          <table
            v-if="dataTrainings.length > 0"
            class="table table-stripped table-bordered"
          >
            <thead class="thead-dark">
              <tr>
                <th scope="col">{{ translations_emp.training_name }}</th>
                <th scope="col">{{ translations_emp.topic }}</th>
                <th scope="col">{{ translations_emp.date }}</th>
                <th scope="col">{{ translations_emp.amount }}</th>
                <th v-if="canAction">{{ translations_emp.action }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(item, index) in dataTrainings" :key="item.id">
                <td v-if="isFormTrainingEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="name"
                    v-model="activeItemTraining.name"
                    :state="errors.name ? false : null"
                    :placeholder="translations_emp.training_name"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.name">
                    {{ errors.name[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.name }}</td>
                <td v-if="isFormTrainingEdited && activeIndex == index">
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="topic"
                    v-model="activeItemTraining.topic"
                    :state="errors.topic ? false : null"
                    :placeholder="translations_emp.topic"
                    trim
                  ></b-form-input>
                  <b-form-invalid-feedback v-if="errors.topic">
                    {{ errors.topic[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.topic }}</td>
                <td v-if="isFormTrainingEdited && activeIndex == index">
                  <b-input-group>
                    <b-form-input
                      type="date"
                      v-model="activeItemTraining.date"
                      :state="errors.date ? false : null"
                      placeholder="YYYY-MM-DD"
                      trim
                    ></b-form-input>
                  </b-input-group>
                  <b-form-invalid-feedback v-if="errors.date">
                    {{ errors.date[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.date | moment("DD/MM/YYYY") }}</td>
                <td v-if="isFormTrainingEdited && activeIndex == index">
                  <b-input-group>
                    <vue-numeric
                      class="form-control form-control-sm"
                      currency="Rp"
                      thousand-separator="."
                      decimal-separator=","
                      v-bind:precision="2"
                      v-model="activeItemTraining.amount"
                    ></vue-numeric>
                  </b-input-group>
                  <b-form-invalid-feedback v-if="errors.amount">
                    {{ errors.amount[0] }}
                  </b-form-invalid-feedback>
                </td>
                <td v-else>{{ item.amount | currency }}</td>
                <td v-if="canAction">
                  <div v-if="isFormTrainingEdited && activeIndex == index">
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
    <modal-form-training
      :id_employee="id_employee"
      :url="url_add_data_training"
      @onSuccess="handledOnSuccess"
    />
  </div>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormTraining from "@/components/ModalFormTraining";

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
      dataTrainings: [],
      isSubmitBusy: false,
      isFormTrainingEdited: false,
      activeItemTraining: {},
      activeIndex: null,
      loading: true,
      errors: {},
      translations_emp: this.$page.translations_emp,
      url_data_training: "employee.training.index",
      url_update_data_training: "employee.training.update",
      url_delete_data_training: "employee.training.destroy",
      url_add_data_training: "employee.training.store",
    };
  },
  created() {
    this.url_data_training = !this.isAdmin
      ? "profile.training.index"
      : "employee.training.index";
    this.url_update_data_training = !this.isAdmin
      ? "profile.training.update"
      : "employee.training.update";
    this.url_delete_data_training = !this.isAdmin
      ? "profile.training.destroy"
      : "employee.training.destroy";
    this.url_add_data_training = !this.isAdmin
      ? "profile.training.store"
      : "employee.training.store";
  },
  mounted() {
    this.getData();
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormTraining,
  },
  methods: {
    getData() {
      Promise.all([this.getDataTraining()]).then((results) => {
        this.loading = false;
        this.dataTrainings = results[0].data;
      });
    },
    getDataTraining: async function () {
      return axios.get(route(this.url_data_training, this.id_employee));
    },
    handledOnSuccess(training) {
      this.dataTrainings = [...this.dataTrainings, training];
    },

    actionEdit(index, id) {
      this.activeIndex = index;
      this.isFormTrainingEdited = true;
      this.activeItemTraining = { ...this.dataTrainings[index] };
    },

    submitUpdate(id) {
      //   let param = !this.isAdmin ? id : [this.id_employee, id];
      axios
        .put(route(this.url_update_data_training, id), this.activeItemTraining)
        .then((response) => {
          this.errors = {};
          this.dataTrainings = _.map(this.dataTrainings, (item) => {
            if (item.id === this.activeItemTraining.id) {
              item = { ...this.activeItemTraining };
            }
            return item;
          });
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
          }

          this.activeItemTraining = {};

          this.isFormTrainingEdited = false;
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            // this.isModalFormBusy = false;
          }
        });
    },

    actionCancel() {
      this.activeItemTraining = {};
      this.isFormTrainingEdited = false;
    },
    actionDelete(idData) {
      this.$bvModal
        .msgBoxConfirm(
          this.translations_emp.msg_delete_train,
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
        .delete(route(this.url_delete_data_training, id))
        .then((response) => {
          if (response.data.message) {
            this.pageFlashes.success = response.data.message;
            this.dataTrainings = _.filter(
              this.dataTrainings,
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

