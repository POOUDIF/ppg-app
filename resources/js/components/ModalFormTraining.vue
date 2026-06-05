<template>
  <div>
    <b-modal
      id="modal-form-training"
      :title="modalTitle"
      :ok-title="translations_emp.add"
      :cancel-title="translations_emp.cancel"
      @ok="handleOkTraining"
      @hidden="resetModalTraining"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitTraining">
          <b-card-body>
            <b-col col md="auto">
              <b-form-group :label="translations_emp.training_name">
                <b-form-input
                  type="text"
                  name="vendor_name"
                  v-model="form.name"
                  :state="errors.name ? false : null"
                  :placeholder="translations_emp.training_name"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.name">
                  {{ errors.name[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group :label="translations_emp.topic">
                <b-form-input
                  type="text"
                  name="topic"
                  v-model="form.topic"
                  :state="errors.topic ? false : null"
                  :placeholder="translations_emp.topic"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.topic">
                  {{ errors.topic[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group :label="translations_emp.date">
                <b-input-group>
                  <b-form-input
                    type="date"
                    v-model="form.date"
                    :state="errors.date ? false : null"
                    placeholder="YYYY-MM-DD"
                    trim
                  ></b-form-input>
                </b-input-group>
                <b-form-invalid-feedback v-if="errors.date">
                  {{ errors.date[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group :label="translations_emp.amount">
                <b-input-group>
                  <vue-numeric
                    class="form-control form-control-sm"
                    currency="Rp"
                    thousand-separator="."
                    decimal-separator=","
                    v-bind:precision="2"
                    v-model="form.amount"
                  ></vue-numeric>
                </b-input-group>
                <b-form-invalid-feedback v-if="errors.amount">
                  {{ errors.amount[0] }}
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
        name: "",
        topic: "",
        date: null,
        amount: 0,
      },
      errors: {},
      translations_emp: this.$page.translations_emp,
      modalTitle: this.$page.translations_emp.add + ' ' + this.$page.translations_emp.training,
      isModalFormBusy: false,
    };
  },
  methods: {
    handleOkTraining(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitTraining();
    },
    resetModalTraining() {
      this.form = {
        name: "",
        topic: "",
        date: null,
        amount: 0,
      };
      this.errors = {};
    },
    handleSubmitTraining() {
      this.isModalFormBusy = true;
      axios
        .post(route(this.url, this.id_employee), this.form)
        .then((response) => {
          //   if (Object.entries(this.errors).length === 0) {
          //     this.$nextTick(() => {
          //         });
          //   }
          this.$bvModal.hide("modal-form-training");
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
