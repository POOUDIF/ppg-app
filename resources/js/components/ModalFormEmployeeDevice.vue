<template>
  <div>
    <b-modal
      id="modal-form-employee-device"
      :title="modalTitle"
      :ok-title="okTitle"
      :cancel-title="cancelTitle"
      @show="getData"
      @ok="handleOK"
      @hidden="resetModalEmpDevice"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmit">
          <b-col col lg="12" md="auto">
            <b-form-group
              id="input-group-title"
              label="Token:"
              label-for="input-title"
            >
              <b-form-input
                id="input-title"
                type="text"
                name="fingerprint_id"
                v-model="form.token"
                :state="errors.token ? false : null"
                placeholder="Token"
                disabled
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.token">
                {{ errors.token[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group
              id="input-group-title"
              label="Fingerprint ID:"
              label-for="input-title"
            >
              <b-form-input
                id="input-title"
                type="text"
                name="fingerprint_id"
                v-model="form.fingerprint_id"
                :state="errors.fingerprint_id ? false : null"
                placeholder="Fingerprint ID"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.fingerprint_id">
                {{ errors.fingerprint_id[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group
              id="input-group-title"
              :label="translations_ref.device_name"
              label-for="input-title"
            >
              <b-form-input
                id="input-title"
                type="text"
                name="device_name"
                v-model="form.device_name"
                :state="errors.device_name ? false : null"
                :placeholder="translations_ref.device_name"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.device_name">
                {{ errors.device_name[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group>
              <b-form-checkbox
                id="checkbox-1"
                v-model="form.is_used"
                name="checkbox-1"
                :value="true"
                :unchecked-value="false"
              >
                is used?
              </b-form-checkbox>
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
    indexEmpDevice: {
      type: Number,
      default: null,
    },
    id_employee: {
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
        token: null,
        fingerprint_id: null,
        device_name: null,
        id_employee: this.id_employee,
        is_used: false,
      },
      modalTitle: "",
      okTitle: "",
      cancelTitle: this.$page.translations_ref.cancel,
      isModalFormBusy: false,
      translations_ref: this.$page.translations_ref,
    };
  },
  methods: {
    getData() {
      if (this.indexEmpDevice !== null) {
        this.modalTitle = this.translations_ref.edit_device;
        this.okTitle = this.translations_ref.save;
        const employeedevice_item =
          this.$page.dataEmpDevices[this.indexEmpDevice];
        this.id_form = employeedevice_item.id;

        this.form = Object.assign({}, this.form, {
          token: employeedevice_item.token,
          fingerprint_id: employeedevice_item.fingerprint_id,
          device_name: employeedevice_item.device_name,
          id_employee: employeedevice_item.id_employee,
          is_used: employeedevice_item.is_used
        });
      } else {
        this.modalTitle = this.translations_ref.add_device;
        this.okTitle = this.translations_ref.add;
      }
    },
    handleOK(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmit();
    },
    resetModalEmpDevice() {
      this.form = {
        fingerprint_id: null,
        device_name: null,
        id_employee: this.id_employee,
        is_used: false,
      };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmit() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(route("employee.device.update", this.id_form), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-employee-device");
                this.resetModalEmpDevice();
              });
            }
          });
      } else {
        this.$inertia
          .post(route("employee.device.store"), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-employee-device");
                this.resetModalEmpDevice();
              });
            }
          });
      }
    },
  },
};
</script>
