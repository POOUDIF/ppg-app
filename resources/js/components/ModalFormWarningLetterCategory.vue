<template>
  <div>
    <b-modal
      id="modal-form-warning-letter-category"
      :title="modalTitle"
      :ok-title="translations_ref.save"
      :cancel-title="translations_ref.cancel"
      @show="getData"
      @ok="handleOkSubmissionType"
      @hidden="resetModalSubmissionType"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitSubmissionType">
          <b-col col lg="12" md="auto">
            <b-form-group :label="translations_ref.name">
              <b-form-input
                type="text"
                name="name"
                v-model="form.name"
                :state="errors.name ? false : null"
                placeholder="Name"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.name">
                {{ errors.name[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group label="Active Month">
              <b-form-input
                type="number"
                name="active_month"
                v-model="form.active_month"
                :state="errors.active_month ? false : null"
                placeholder="Active Month"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.active_month">
                {{ errors.active_month[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group
              label="Next Level"
              label-for="input-title"
              :invalid-feedback="errors.id_parent ? errors.id_parent[0] : ''"
              :state="errors.id_parent ? false : null"
            >
              <v-select
                label="name"
                placeholder="-- Select Next Level --"
                :options="dataNextLevel"
                :reduce="type => type.id"
                v-model="form.id_parent"
              >
              </v-select>
              <b-form-invalid-feedback v-if="errors.id_parent">
                {{ errors.id_parent[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
          </b-col>
        </b-form>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
export default {
  props: {
    indexWLCategory: {
      type: Number,
      default: null
    },
    errors: {
      type: Object,
      default: {}
    }
  },
  data() {
    return {
      form: {
        name: "",
        active_month: null,
        id_parent: null
      },
      modalTitle: "",
      isModalFormBusy: false,
      dataNextLevel: [],
      translations_ref: this.$page.translations_ref,
      warning_letter_category_api: "attendance.warning-letter-category-api"
    };
  },
  mounted() {},
  methods: {
    getWLNextLevel() {
      return axios.get(route(this.warning_letter_category_api));
    },
    getData() {
      this.isModalFormBusy = true;
      if (this.indexWLCategory !== null) {
        const wl_category = this.$page.dataWLCategories.data[
          this.indexWLCategory
        ];
        this.id_form = wl_category.id;
        this.form = Object.assign({}, this.form, {
          name: wl_category.name,
          active_month: wl_category.active_month,
          id_parent: wl_category.id_parent
        });
        this.modalTitle = "Edit " + wl_category.name;
      } else {
        this.modalTitle = "Add New Warning Letter Category";
      }

      Promise.all([this.getWLNextLevel()]).then(results => {
        const { data } = results[0];
        this.isModalFormBusy = false;
        if (data.length > 0) {
          this.dataNextLevel = [
            ...data.filter(next => next.id != this.id_form)
          ];
        }
      });
    },
    handleOkSubmissionType(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitSubmissionType();
    },
    resetModalSubmissionType() {
      this.form = {
        name: "",
        active_month: null,
        id_parent: null,
        parent: null
      };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmitSubmissionType() {
      this.isModalFormBusy = true;
      const form = {
        name: this.form.name,
        active_month: this.form.active_month,
        id_parent: this.form.id_parent
      };

      if (this.id_form) {
        this.$inertia
          .put(
            route("attendance.warning-letter-category.update", this.id_form),
            form
          )
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-warning-letter-category");
                this.resetModalSubmissionType();
              });
            }
          });
      } else {
        this.$inertia
          .post(route("attendance.warning-letter-category.store"), form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-warning-letter-category");
                this.resetModalSubmissionType();
              });
            }
          });
      }
    }
  }
};
</script>
