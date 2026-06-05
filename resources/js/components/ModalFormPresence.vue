<template>
  <div>
    <b-modal
      id="modal-form-presence"
      title="Update Employee Presence"
      ok-title="Add"
      @ok="handleOkPresence"
      @show="getData"
      @hidden="resetModalPresence"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitPresence">
          <b-card-body class="p-0">
            <b-col col lg="10" md="auto">
              <label for="example-input">Date</label>
              <b-input-group class="mb-3">
                <b-form-datepicker
                  id="ex-disabled-readonly"
                  v-model="date"
                  disabled
                ></b-form-datepicker>
              </b-input-group>
              <label for="example-input">Choose a Time In</label>
              <b-input-group class="mb-3">
                <b-form-timepicker
                  v-model="form.in"
                  locale="en"
                ></b-form-timepicker>
                <!-- <b-form-input
                  id="example-input"
                  v-model="form.in"
                  type="text"
                  placeholder="HH:mm:ss"
                ></b-form-input>
                <b-input-group-append>
                  <b-form-timepicker
                    v-model="form.in"
                    button-only
                    right
                    show-seconds
                    locale="en"
                    aria-controls="example-input"
                  ></b-form-timepicker>
                </b-input-group-append> -->
              </b-input-group>
              <label for="example-input2">Choose a Time Out</label>
              <b-input-group class="mb-3">
                <b-form-timepicker
                  v-model="form.out"
                  locale="en"
                ></b-form-timepicker>
                <!-- <b-form-input
                  id="example-input2"
                  v-model="form.out"
                  type="text"
                  placeholder="HH:mm:ss"
                ></b-form-input>
                <b-input-group-append>
                  <b-form-timepicker
                    v-model="form.out"
                    button-only
                    right
                    show-seconds
                    locale="en"
                    aria-controls="example-input2"
                  ></b-form-timepicker>
                </b-input-group-append> -->
              </b-input-group>
              <!-- <b-form-group
                id="input-group-title"
                label="Keterangan:"
                label-for="input-title"
              >
                <b-form-input
                  id="input-title"
                  type="text"
                  name="keterangan"
                  v-model="form.keterangan"
                  placeholder="Keterangan"
                  trim
                ></b-form-input>
              </b-form-group> -->
            </b-col>
          </b-card-body>
        </b-form>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
export default {
  props: ["indexPresence", "dataPresences"],
  // indexPresence: {
  //   type: Number,
  //   default: null,
  // },

  data() {
    return {
      date: null,
      form: {},
      errors: {},
      modalTitle: "Edit Employee Presence",
      isModalFormBusy: false,
      //   url_add_data_emergency: "employee.emergency.store",
    };
  },
  methods: {
    getData() {
      const employeepresence_item = this.dataPresences[this.indexPresence];
      this.date = employeepresence_item.date;
      this.form = Object.assign({}, this.form, {
        id: employeepresence_item.id,
        in: employeepresence_item.in,
        out: employeepresence_item.out,
        // keterangan: employeepresence_item.keterangan,
      });
    },
    handleOkPresence(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitPresence();
    },
    resetModalPresence() {
      this.form = {};
      this.errors = {};
    },
    handleSubmitPresence() {
      this.form.in = this.form.in.split(":").slice(0, 2).join(":");
      this.form.out = this.form.out.split(":").slice(0, 2).join(":");
      //   console.log("form = ", this.form);
      this.$emit("onSuccess", this.form);
      this.$nextTick(() => {
        this.$bvModal.hide("modal-form-presence");
      });
      // this.$bvModal.hide("modal-form-presence");

      console.log("submit");

      //   this.isModalFormBusy = true;
      //   axios
      //     .post(route(this.url_add_data_emergency, this.id_employee), this.form)
      //     .then((response) => {
      //       //   if (Object.entries(this.errors).length === 0) {
      //       //     this.$nextTick(() => {
      //       //         });
      //       //   }
      //       this.$bvModal.hide("modal-form-presence");
      //       this.isModalFormBusy = false;
      //       let id = response.data.id;
      //       this.form.id = id;
      //       this.$emit("onSuccess", this.form);
      //       //   this.dataEmergency = [...this.dataEmergency, this.form];
      //       if (response.data.status == 200) {
      //         this.pageFlashes.success = response.data.message;
      //       } else {
      //         this.pageFlashes.success = response.data.message;
      //       }
      //     })
      //     .catch((error) => {
      //       if (error.response) {
      //         this.errors = { ...error.response.data.errors };
      //         this.isModalFormBusy = false;
      //       }
      //     });
    },
  },
};
</script>
