<template>
  <div>
    <b-modal
      id="modal-form-emp-contract"
      :title="modalTitle"
      :ok-title="translations_emp.add"
      :cancel-title="translations_emp.cancel"
      @ok="handleOkContract"
      @hidden="resetModalContract"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitContract">
          <b-card-body>
            <b-col col lg="10" md="auto">
               <b-form-group
                :label="translations_emp.start_contract"
                :invalid-feedback="errors.start_contract ? errors.start_contract[0] : ''"
                :state="errors.start_contract ? false : null"
              >
                <b-input-group>
                  <date-picker
                    v-model="form.start_contract"
                    :input-class="
                      !errors.start_contract
                        ? 'form-control'
                        : 'form-control is-invalid'
                    "
                    :placeholder="translations_emp.placeholder_date"
                    valueType="format"
                    style="width: 700px"
                  ></date-picker>
                </b-input-group>
                <b-form-invalid-feedback v-if="errors.start_contract">
                  {{ errors.start_contract[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
               <b-form-group
                :label="translations_emp.end_contract"
                :invalid-feedback="errors.end_contract ? errors.end_contract[0] : ''"
                :state="errors.end_contract ? false : null"
              >
                <b-input-group>
                  <date-picker
                    v-model="form.end_contract"
                    :input-class="
                      !errors.end_contract
                        ? 'form-control'
                        : 'form-control is-invalid'
                    "
                    :placeholder="translations_emp.placeholder_date"
                    valueType="format"
                    style="width: 700px"
                  ></date-picker>
                </b-input-group>
                <b-form-invalid-feedback v-if="errors.end_contract">
                  {{ errors.end_contract[0] }}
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
      errors: {},
      modalTitle: this.$page.translations_emp.add + ' ' + this.$page.translations_emp.emp_contract,
      isModalFormBusy: false,
      translations_emp: this.$page.translations_emp
    };
  },
  methods: {
    handleOkContract(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitContract();
    },
    resetModalContract() {
      this.form = {};
      this.errors = {};
    },
    handleSubmitContract() {
      this.isModalFormBusy = true;
      axios
        .post(route(this.url, this.id_employee), this.form)
        .then((response) => {
          this.$bvModal.hide("modal-form-emp-contract");
          this.isModalFormBusy = false;
          let id = response.data.id;
          this.form.id = id;
          this.$emit("onSuccess", this.form);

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
