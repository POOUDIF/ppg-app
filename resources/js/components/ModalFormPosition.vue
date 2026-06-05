<template>
  <div>
    <b-modal
      id="modal-form-position"
      :title="modalTitle"
      :ok-title="translationsPosition.save"
      :cancel-title="translationsPosition.cancel"
      @show="getData"
      @ok="handleOkSubmissionType"
      @hidden="resetModalPosition"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitPosition">
          <b-col col lg="12" md="auto">
            <b-form-group
              id="input-group-title"
              :label="translationsPosition.department"
              label-for="input-title"
              :invalid-feedback="
                errors.id_department ? errors.id_department[0] : ''
              "
              :state="errors.id_department ? false : null"
            >
              <v-select
                label="name"
                placeholder="-- Select Department --"
                :options="dataDepartment"
                v-model="form.id_department"
                :reduce="(branch) => branch.id"
                :required="!form.id_department"
              ></v-select>
            </b-form-group>
            <b-form-group :label="translationsPosition.name">
              <b-form-input
                type="text"
                v-model="form.position_name"
                :state="errors.position_name ? false : null"
                :placeholder="translationsPosition.name"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.position_name">
                {{ errors.position_name[0] }}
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
    indexPosition: {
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
        position_name: "",
        id_department: null,
      },
      id_form: null,
      modalTitle: "",
      isModalFormBusy: false,
      translationsPosition: this.$page.translationsPosition,
      dataDepartment: [],
    };
  },
  methods: {
    getDepartment() {
      return axios.get(route("ref.department"));
    },
    getData() {
      if (this.indexPosition !== null) {
        this.modalTitle = "Edit Position";
        const position_item = this.$page.dataPosition.data[this.indexPosition];
        this.id_form = position_item.id;
        this.form = Object.assign({}, this.form, {
          position_name: position_item.position_name,
          id_department: position_item.id_department,
        });
      } else {
        this.modalTitle = "Add New Position";
      }

      Promise.all([this.getDepartment()]).then((results) => {
        this.isModalFormBusy = false;
        this.dataDepartment = results[0].data.data;
      });
    },
    handleOkSubmissionType(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitPosition();
    },
    resetModalPosition() {
      this.form = {
        position_name: "",
        id_department: "",
      };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmitPosition() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(route("position.update", this.id_form), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-position");
                this.resetModalPosition();
              });
            }
          });
      } else {
        this.$inertia.post(route("position.store"), this.form).then(() => {
          this.isModalFormBusy = false;
          if (Object.entries(this.errors).length === 0) {
            this.$nextTick(() => {
              this.$bvModal.hide("modal-form-position");
              this.resetModalPosition();
            });
          }
        });
      }
    },
  },
};
</script>
