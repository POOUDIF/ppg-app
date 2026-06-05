<template>
  <div>
    <b-modal
      id="modal-form-annual-period"
      :title="modalTitle"
      :ok-title="okTitle"
      @show="getData"
      @ok="handleOkLeaveType"
      @hidden="resetModalLeaveType"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitLeaveType">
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
              label="Year Period:"
              label-for="input-title"
            >
              <date-picker
                v-model="form.year"
                valueType="format"
                format="YYYY"
                type="year"
                :default-value="form.year"
                :disabled-date="disabledDate"
              ></date-picker>
              <b-form-invalid-feedback v-if="errors.year">
                {{ errors.year[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group
              label="Start Date"
              :invalid-feedback="errors.start_date ? errors.start_date[0] : ''"
              :state="errors.start_date ? false : null"
              v-if="indexRefLeave != null"
            >
              <b-input-group>
                <date-picker
                  v-model="form.start_date"
                  :input-class="
                    !errors.start_date
                      ? 'form-control'
                      : 'form-control is-invalid'
                  "
                  placeholder="-- Select Date --"
                  valueType="format"
                  style="width: 700px"
                  :disabled-date="disabledStartDate"
                ></date-picker>
              </b-input-group>
              <b-form-invalid-feedback v-if="errors.start_date">
                {{ errors.start_date[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group
              label="Expired Date"
              :invalid-feedback="
                errors.expired_date ? errors.expired_date[0] : ''
              "
              :state="errors.expired_date ? false : null"
              v-if="indexRefLeave != null"
            >
              <b-input-group>
                <date-picker
                  v-model="form.expired_date"
                  :input-class="
                    !errors.expired_date
                      ? 'form-control'
                      : 'form-control is-invalid'
                  "
                  placeholder="-- Select Date --"
                  valueType="format"
                  style="width: 700px"
                  :disabled-date="disabledExpiredDate"
                ></date-picker>
              </b-input-group>
              <b-form-invalid-feedback v-if="errors.expired_date">
                {{ errors.expired_date[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group
              id="input-group-title"
              label="Quota (day):"
              label-for="input-title"
            >
              <b-form-input
                id="input-title"
                type="number"
                name="quota"
                v-model="form.quota"
                :min="0"
                :state="errors.quota ? false : null"
                placeholder="ex: 12"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.quota">
                {{ errors.quota[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group
              id="input-group-title"
              label="Block Leave Quota (day):"
              label-for="input-title"
            >
              <b-form-input
                type="number"
                v-model="form.bl_quota"
                :min="0"
                :state="errors.bl_quota ? false : null"
                placeholder="ex: 5"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.bl_quota">
                {{ errors.bl_quota[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <!-- <b-form-group
              id="input-group-title"
              label=""
              label-for="input-title"
            >
              <b-form-checkbox
                id="checkbox-1"
                v-model="form.leave_deduction"
                name="checkbox-1"
                :value="true"
                :unchecked-value="false"
              >
                Leave Deduction
              </b-form-checkbox>
              <b-form-invalid-feedback v-if="errors.leave_deduction">
                {{ errors.leave_deduction[0] }}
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
    indexRefLeave: {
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
        type: null,
        quota: null,
        bl_quota: null,
        year: new Date(Date.now()).getFullYear().toString(),
        leave_deduction: false,
      },
      modalTitle: "",
      okTitle: "",
      isModalFormBusy: false,
      options: [
        {
          value: null,
          text: "--Please select a leave type--",
        },
        { value: "annual", text: "Annual" },
        { value: "maternity", text: "Maternity" },
      ],
    };
  },
  methods: {
    getData() {
      if (this.indexRefLeave !== null) {
        this.modalTitle = "Edit Annual Leave Period";
        this.okTitle = "Save";
        const refleavetype_item =
          this.$page.dataRefAnnualPeriod.data[this.indexRefLeave];
        this.id_form = refleavetype_item.id;

        this.form = Object.assign({}, this.form, {
          name: refleavetype_item.name,
          type: refleavetype_item.type,
          start_date: refleavetype_item.start_date,
          expired_date: refleavetype_item.expired_date,
          year: refleavetype_item.year.toString(),
          quota: refleavetype_item.quota,
          bl_quota: refleavetype_item.bl_quota,
          leave_deduction: refleavetype_item.leave_deduction,
        });
      } else {
        this.modalTitle = "Add New Annual Leave Period";
        this.okTitle = "Add";
      }
    },
    handleOkLeaveType(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitLeaveType();
    },
    resetModalLeaveType() {
      this.form = {
        name: null,
        type: null,
        quota: null,
        bl_quota: null,
        year: new Date(Date.now()).getFullYear().toString(),
        leave_deduction: false,
      };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmitLeaveType() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(route("attendance.leave.update", this.id_form), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-annual-period");
                this.resetModalLeaveType();
              });
            }
          });
      } else {
        this.$inertia
          .post(route("attendance.leave.store"), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-annual-period");
                this.resetModalLeaveType();
              });
            }
          });
      }
    },
    disabledDate(date) {
      const today = moment(new Date(Date.now())).year();
      const current = moment(date).year();
      if (
        (!this.form.year && current < today) ||
        (this.form.year && current < this.form.year)
      )
        return true;
    },
    disabledStartDate(date) {
      const today = moment(new Date(Date.now())).format("YYYY-MM-DD");
      const current = moment(date).format("YYYY-MM-DD");
      if (
        (!this.form.start_date && current < today) ||
        (this.form.start_date && current < this.form.start_date)
      )
        return true;
    },
    disabledExpiredDate(date) {
      const today = moment(new Date(Date.now())).format("YYYY-MM-DD");
      const current = moment(date).format("YYYY-MM-DD");
      if (
        (!this.form.expired_date && current < today) ||
        (this.form.expired_date && current < this.form.expired_date)
      )
        return true;
    },
  },
};
</script>
