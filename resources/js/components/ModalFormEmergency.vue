<template>
  <div>
    <b-modal
      id="modal-emergency-contact"
      :title="modalTitle"
      :ok-title="translations_emp.add"
      :cancel-title="translations_emp.cancel"
      @ok="handleOkEmergency"
      @hidden="resetModalEmergency"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitEmergency">
          <b-card-body>
            <b-col col lg="10" md="auto">
              <b-form-group
                id="input-group-title"
                :label="translations_emp.name"
                label-for="input-title"
              >
                <b-form-input
                  id="input-title"
                  type="text"
                  name="name"
                  v-model="form.name"
                  :state="errors.name ? false : null"
                  :placeholder="translations_emp.name"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.name">
                    {{ errors.name[0] }}
                  </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group
                id="input-group-title"
                :label="translations_emp.phone"
                label-for="input-title"
              >
                <b-form-input
                  id="input-title"
                  type="text"
                  name="contact"
                  v-model="form.contact"
                  :state="errors.contact ? false : null"
                  :placeholder="translations_emp.phone"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.contact">
                    {{ errors.contact[0] }}
                  </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group
                id="input-group-title"
                :label="translations_emp.relation"
                label-for="input-title"
              >
                <b-form-select
                  :placeholder="translations_emp.placeholder_relation"
                  :options="options"
                  v-model="form.rel"
                  :state="errors.rel ? false : null"
                >
                </b-form-select>
                <b-form-invalid-feedback v-if="errors.rel">
                    {{ errors.rel[0] }}
                  </b-form-invalid-feedback>
              </b-form-group>
                <b-form-group
                id="input-group-title"
                :label="translations_emp.address"
                label-for="input-title"
              >
                <b-form-textarea
                  id="input-title"
                  type="text"
                  name="address"
                  v-model="form.address"
                  :state="errors.address ? false : null"
                  :placeholder="translations_emp.address"
                  rows="3"
                  max-rows="6"
                  trim
                ></b-form-textarea>
                <b-form-invalid-feedback v-if="errors.address">
                    {{ errors.address[0] }}
                  </b-form-invalid-feedback>
              </b-form-group>
            </b-col>
          </b-card-body>
        </b-form>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
export default {
  props: {
    id_employee: {
      type: Number,
      required: true,
    },
    url: {
      type: String,
      required: true,
    },
  },
  data() {
    return {
      form: {
        name: null,
        contact: null,
        rel: null,
      },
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
      modalTitle: this.$page.translations_emp.add + ' ' + this.$page.translations_emp.emergency_contact,
      isModalFormBusy: false,
    };
  },
  methods: {
    handleOkEmergency(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitEmergency();
    },
    resetModalEmergency() {
      this.form = {
        name: null,
        contact: null,
        rel: null,
        address: null,
      };
      this.errors = {};
    },
    handleSubmitEmergency() {
      this.isModalFormBusy = true;
      axios
        .post(route(this.url, this.id_employee), this.form)
        .then((response) => {
          //   if (Object.entries(this.errors).length === 0) {
          //     this.$nextTick(() => {
          //         });
          //   }
          this.$bvModal.hide("modal-emergency-contact");
          this.isModalFormBusy = false;
          let id = response.data.id;
          this.form.id = id;
          this.$emit("onSuccess", this.form);
          //   this.dataEmergency = [...this.dataEmergency, this.form];

          if (response.data.status == 200) {
            this.pageFlashes.success = response.data.message;
          } else {
            this.pageFlashes.success = response.data.message;
          }
        })
        .catch((error) => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            this.isModalFormBusy = false;
          }
        });
    },
  },
};
</script>
