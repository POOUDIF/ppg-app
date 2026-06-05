<template>
  <div>
    <b-modal
      id="modal-form-submission-type"
      :title="modalTitle"
      :ok-title="okTitle"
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
            <b-form-group
              id="input-group-title"
              label="Name:"
              label-for="input-title"
            >
              <b-form-input
                id="input-title"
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
            <b-form-group
              id="input-group-title"
              label="Alias:"
              label-for="input-title"
            >
              <b-form-input
                id="input-title"
                type="text"
                name="alias"
                v-model="form.alias"
                :maxlength="max"
                :state="errors.alias ? false : null"
                placeholder="max 3 character"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.alias">
                {{ errors.alias[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group
              id="input-group-title"
              label=""
              label-for="input-title"
            >
              <b-form-checkbox
                id="checkbox-1"
                v-model="form.is_payment"
                name="checkbox-1"
                :value="true"
                :unchecked-value="false"
              >
                Include Payment
              </b-form-checkbox>
              <b-form-invalid-feedback v-if="errors.is_payment">
                {{ errors.is_payment[0] }}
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
    indexRefSubType: {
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
        name: null,
        alias: null,
        is_payment: false,
      },
      modalTitle: "",
      okTitle: "",
      isModalFormBusy: false,
      max: 3,
    };
  },
  methods: {
    // handleInputOnChange() {
    //   this.form.alias = this.form.alias.toUpperCase();
    // },
    getData() {
      if (this.indexRefSubType !== null) {
        this.modalTitle = "Edit Submission Type";
        this.okTitle = "Save";
        const refsubmissiontype_item =
          this.$page.dataRefSubType.data[this.indexRefSubType];
        this.id_form = refsubmissiontype_item.id;

        this.form = Object.assign({}, this.form, {
          name: refsubmissiontype_item.name,
          alias: refsubmissiontype_item.alias,
          is_payment: refsubmissiontype_item.is_payment,
        });
      } else {
        this.modalTitle = "Add New Submission Type";
        this.okTitle = "Add";
      }
    },
    handleOkSubmissionType(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitSubmissionType();
    },
    resetModalSubmissionType() {
      this.form = {
        name: null,
        alias: null,
        is_payment: false,
      };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmitSubmissionType() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(
            route("attendance.submission-type.update", this.id_form),
            this.form
          )
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-submission-type");
                this.resetModalSubmissionType();
              });
            }
          });
      } else {
        this.$inertia
          .post(route("attendance.submission-type.store"), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-submission-type");
                this.resetModalSubmissionType();
              });
            }
          });
      }
    },
  },
};
</script>
