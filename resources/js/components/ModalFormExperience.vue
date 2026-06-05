<template>
  <div>
    <b-modal
      id="modal-form-experience"
      :title="modalTitle"
      :ok-title="translations_emp.add"
      :cancel-title="translations_emp.cancel"
      @ok="handleOkExperience"
      @hidden="resetModalExperience"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitExperience">
          <b-card-body>
            <b-col col lg="10" md="auto">
              <b-form-group id="input-group-title" :label="translations_emp.position">
                <b-form-input
                  id="input-title"
                  type="text"
                  name="position"
                  v-model="form.position"
                  :state="errors.position ? false : null"
                  :placeholder="translations_emp.position"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.position">
                  {{ errors.position[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group :label="translations_emp.company">
                <b-form-input
                  type="text"
                  v-model="form.company_name"
                  :state="errors.company_name ? false : null"
                  :placeholder="translations_emp.company"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.company_name">
                  {{ errors.company_name[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group :label="translations_emp.period">
                <b-form-input
                  type="text"
                  v-model="form.period"
                  :state="errors.period ? false : null"
                  placeholder="ex: 2021-2022"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.period">
                  {{ errors.period[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group
                id="input-group-title"
                :label="translations_emp.desc"
                label-for="input-title"
              >
                <b-form-textarea
                  id="input-title"
                  type="text"
                  name="description"
                  v-model="form.desc"
                  :state="errors.desc ? false : null"
                  :placeholder="translations_emp.desc"
                  rows="3"
                  max-rows="6"
                  trim
                ></b-form-textarea>
                <b-form-invalid-feedback v-if="errors.desc">
                  {{ errors.desc[0] }}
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
      form: {},
      id_form: null,
      errors: {},
      //   dataEmergency: [],
      translations_emp: this.$page.translations_emp,
      modalTitle: this.$page.translations_emp.add + ' ' + this.$page.translations_emp.work_exp,
      isModalFormBusy: false,
    };
  },
  methods: {
    handleOkExperience(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitExperience();
    },
    resetModalExperience() {
      this.form = {};
      this.errors = {};
    },
    handleSubmitExperience() {
      this.isModalFormBusy = true;
      axios
        .post(route(this.url, this.id_employee), this.form)
        .then((response) => {
          //   if (Object.entries(this.errors).length === 0) {
          //     this.$nextTick(() => {
          //         });
          //   }
          this.$bvModal.hide("modal-form-experience");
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
