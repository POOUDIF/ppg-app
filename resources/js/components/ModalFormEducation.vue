<template>
  <div>
    <b-modal
      id="modal-employee-education"
      :title="modalTitle"
      :ok-title="translations_emp.add"
      :cancel-title="translations_emp.cancel"
      @ok="handleOkEducation"
      @hidden="resetModalEducation"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitEducation">
          <b-card-body>
            <b-col col lg="10" md="auto">
              <b-form-group
                id="input-group-title"
                :label="translations_emp.title"
                label-for="input-title"
              >
                <b-form-select
                  :placeholder="translations_emp.placeholder_title"
                  :options="options"
                  :state="errors.title ? false : null"
                  v-model="form.title"
                >
                </b-form-select>
                <b-form-invalid-feedback v-if="errors.title">
                  {{ errors.title[0] }}
                </b-form-invalid-feedback>
              </b-form-group>

              <b-form-group
                id="input-group-title"
                :label="translations_emp.period"
                label-for="input-title"
              >
                <b-form-input
                  id="input-title"
                  type="text"
                  name="period (year)"
                  v-model="form.period"
                  :state="errors.period ? false : null"
                  placeholder="ex: 2019-2022"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.period">
                  {{ errors.period[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group
                id="input-group-title"
                :label="translations_emp.score"
                label-for="input-title"
              >
                <b-form-input
                  id="input-title"
                  type="number"
                  name="score"
                  step="0.01"
                  v-model="form.score"
                  :state="errors.score ? false : null"
                  placeholder="ex: 4.00 or 100.00"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.score">
                  {{ errors.score[0] }}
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
      form: {
        title: null,
        desc: null,
        period: null,
        score: null,
      },
      errors: {},
      modalTitle: this.$page.translations_emp.add + ' ' + this.$page.translations_emp.education,
      isModalFormBusy: false,
      translations_emp: this.$page.translations_emp,
      options: [
        {
          value: null,
          text: this.$page.translations_emp.placeholder_title,
        },
        { value: "s3", text: "S3" },
        { value: "s2", text: "S2" },
        { value: "s1/d4", text: "S1/D4" },
        { value: "d3", text: "D3" },
        { value: "sma", text: "SMA" },
        { value: "smp", text: "SMP" },
        { value: "sd", text: "SD" },
      ],
    };
  },
  methods: {
    handleOkEducation(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitEducation();
    },
    resetModalEducation() {
      this.form = {
        title: null,
        desc: null,
      };
      this.errors = {};
    },
    handleSubmitEducation() {
      this.isModalFormBusy = true;
      axios
        .post(route(this.url, this.id_employee), this.form)
        .then((response) => {
          //   console.log(response);
          //   this.errors = {};
          //   if (Object.entries(this.errors).length === 0) {
          //     this.$nextTick(() => {
          //         });
          //   }
          this.$bvModal.hide("modal-employee-education");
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
