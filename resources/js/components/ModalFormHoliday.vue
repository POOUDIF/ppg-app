<template>
  <div>
    <b-modal
      id="modal-form-holiday"
      :title="modalTitle"
      :ok-title="translations_ref.save"
      :cancel-title="translations_ref.cancel"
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
              :label="translations_ref.year_period"
              label-for="input-title"
            >
              <date-picker
                v-model="form.year"
                valueType="format"
                format="YYYY"
                type="year"
                input-class="form-control"
                :default-value="form.year"
                :class="errors.year && 'is-invalid'"
              ></date-picker>
              <b-form-invalid-feedback v-if="errors.year">
                {{ errors.year[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group :label="translations_ref.date">
              <date-picker
                v-model="form.date"
                :placeholder="translations_ref.date"
                valueType="YYYY-MM-DD"
                format="DD/MM/YYYY"
                type="date"
                input-class="form-control"
                :class="errors.date && 'is-invalid'"
                :disabled-date="disabledHolidays"
              ></date-picker>
              <b-form-invalid-feedback v-if="errors.date">
                {{ errors.date[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group :label="translations_ref.event">
              <b-form-input
                type="text"
                name="event"
                v-model="form.event"
                :state="errors.event ? false : null"
                placeholder="Event"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.event">
                {{ errors.event[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group label="">
              <b-form-checkbox
                v-model="form.is_leave"
                :value="true"
                :unchecked-value="false"
              >
                {{ translations_ref.leave_deduct }}
              </b-form-checkbox>
              <b-form-invalid-feedback v-if="errors.is_leave">
                {{ errors.is_leave[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <!-- <hr />
            <b-form-group
              label="Leave Period"
              label-for="input-title"
              :invalid-feedback="
                errors.leave_period ? errors.leave_period[0] : ''
              "
              :state="errors.leave_period ? false : null"
            >
              <v-select
                label="fullname"
                placeholder="-- Select Annual Leave Period --"
                :options="dataLeaveTypes"
                :reduce="(type) => type.id"
                v-model="form.leave_period"
                :disabled="!form.is_leave"
              >
              </v-select>
              <b-form-invalid-feedback v-if="errors.leave_period">
                {{ errors.leave_period[0] }}
              </b-form-invalid-feedback>
            </b-form-group> -->
          </b-col>
        </b-form>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
export default {
  props: {
    indexHoliday: {
      type: Number,
      default: null,
    },
    errors: {
      type: Object,
      default: {},
    },
  },
//   watch: {
//     "form.is_leave": function (newVal) {
//       if (!newVal) this.form.leave_period = null;
//     },
//   },
  data() {
    return {
      form: {
        date: null,
        event: "",
        is_leave: false,
        year: new Date(Date.now()).getFullYear().toString(),
        // leave_period: null,
      },
      modalTitle: "",
      isModalFormBusy: false,
      dataLeaveTypes: [],
      translations_ref: this.$page.translations_ref,
      url_get_leave_type: "ref.annual-periods",
    };
  },
//   mounted() {
//     Promise.all([this.getAnnualPeriods()]).then((results) => {
//       this.busy = false;
//       this.dataLeaveTypes = [...results[0].data.data];
//     });
//     // this.selectedYear = new Date(Date.now()).getFullYear();
//     // console.log(this.selectedYear)
//     // this.changeSelected();
//   },
  methods: {
    // getAnnualPeriods() {
    //   return axios.get(route(this.url_get_leave_type));
    // },
    getData() {
      if (this.indexHoliday !== null) {
        this.modalTitle = "Edit Holiday";
        const refholiday_item = this.$page.dataHolidays.data[this.indexHoliday];
        this.id_form = refholiday_item.id;
        this.form = Object.assign({}, this.form, {
          date: refholiday_item.date,
          year: refholiday_item.year.toString(),
          event: refholiday_item.event,
        //   leave_period: refholiday_item.leave_period,
          is_leave: refholiday_item.is_leave,
        });
      } else {
        this.modalTitle = "Add New Holiday";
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
        date: null,
        event: "",
        is_leave: false,
        year: new Date(Date.now()).getFullYear().toString(),
      };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmitSubmissionType() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(route("attendance.refHolidays.update", this.id_form), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-holiday");
                this.resetModalSubmissionType();
              });
            }
          });
      } else {
        this.$inertia
          .post(route("attendance.refHolidays.store"), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-holiday");
                this.resetModalSubmissionType();
              });
            }
          });
      }
    },
    disabledHolidays(date) {
      const holidays = [...this.$page.holidays];
      return _.some(holidays, { date: moment(date).format("YYYY-MM-DD") });
    },
  },
};
</script>
