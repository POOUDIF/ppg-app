<template>
  <div>
    <b-modal
      id="modal-form-department"
      :title="modalTitle"
      :ok-title="translationsDepartment.save"
      :cancel-title="translationsDepartment.cancel"
      @show="getData"
      @ok="handleOkSubmissionType"
      @hidden="resetModalDepartment"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitDepartment">
          <b-col col lg="12" md="auto">
            <b-form-group :label="translationsDepartment.name">
              <b-form-input
                type="text"
                v-model="form.department_name"
                :state="errors.department_name ? false : null"
                :placeholder="translationsDepartment.name"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.department_name">
                {{ errors.department_name[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group :label="translationsDepartment.alias">
              <b-form-input
                type="text"
                v-model="form.alias"
                :state="errors.alias ? false : null"
                :placeholder="translationsDepartment.alias"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.alias">
                {{ errors.alias[0] }}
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
    indexDepartment: {
      type: Number,
      default: null,
    },
    errors: {
      type: Object,
      default: {},
    },
  },
  data() {
    return {
      form: {
        department_name: "",
        alias: "",
      },
      id_form: null,
      modalTitle: "",
      isModalFormBusy: false,
      translationsDepartment: this.$page.translationsDepartment,
    };
  },
  methods: {
    getData() {
      if (this.indexDepartment !== null) {
        this.modalTitle = "Edit Department";
        const department_item =
          this.$page.dataDepartment.data[this.indexDepartment];
        this.id_form = department_item.id;
        this.form = Object.assign({}, this.form, {
          department_name: department_item.department_name,
          alias: department_item.alias,
        });
      } else {
        this.modalTitle = "Add New Department";
      }
    },
    handleOkSubmissionType(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitDepartment();
    },
    resetModalDepartment() {
      this.form = {
        department_name: "",
        alias: "",
      };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmitDepartment() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(route("department.update", this.id_form), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-department");
                this.resetModalDepartment();
              });
            }
          });
      } else {
        this.$inertia.post(route("department.store"), this.form).then(() => {
          this.isModalFormBusy = false;
          if (Object.entries(this.errors).length === 0) {
            this.$nextTick(() => {
              this.$bvModal.hide("modal-form-department");
              this.resetModalDepartment();
            });
          }
        });
      }
    },
  },
};
</script>
