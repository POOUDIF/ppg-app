<template>
  <div>
    <b-modal
      id="modal-form-working-hour"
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
            <b-form-group :label="translations_ref.name">
              <b-form-input
                type="text"
                v-model="form.name"
                :state="errors.name ? false : null"
                :placeholder="translations_ref.name"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.name">
                {{ errors.name[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group
              id="input-group-title"
              :label="translations_ref.time_in"
              label-for="input-title"
            >
              <date-picker
                v-model="form.time_in"
                placeholder="In"
                valueType="HH:mm"
                format="HH:mm"
                type="time"
                input-class="form-control"
                :class="errors.time_in && 'is-invalid'"
                :default-value="form.time_in"
              ></date-picker>
              <b-form-invalid-feedback v-if="errors.time_in">
                {{ errors.time_in[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group :label="translations_ref.time_out">
              <date-picker
                v-model="form.time_out"
                :placeholder="translations_ref.time_out"
                valueType="HH:mm"
                format="HH:mm"
                type="time"
                input-class="form-control"
                :class="errors.time_out && 'is-invalid'"
                :default-value="form.time_out"
              ></date-picker>
              <b-form-invalid-feedback v-if="errors.time_out">
                {{ errors.time_out[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <!-- <b-form-group label="">
              <b-form-checkbox
                v-model="form.holiday_rule"
                :value="true"
                :unchecked-value="false"
              >
                holiday rule
              </b-form-checkbox>
              <b-form-invalid-feedback v-if="errors.holiday_rule">
                {{ errors.holiday_rule[0] }}
              </b-form-invalid-feedback>
            </b-form-group> -->
            <b-form-group :label="translations_ref.working_days">
              <input-dayweek v-model="form.working_days"></input-dayweek>
              <b-form-invalid-feedback v-if="errors.working_day">
                {{ errors.working_days[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group :label="translations_ref.for">
              <b-form-select
                v-if="options.length > 0"
                v-model="form.id_wh_opt"
                size="sm"
                :state="errors.id_wh_opt ? false : null"
              >
                <b-form-select-option
                  v-for="opt in options"
                  :key="opt.id"
                  :value="opt.id"
                  >{{ opt.name }}
                </b-form-select-option>
              </b-form-select>
              <b-form-invalid-feedback v-if="errors.id_wh_opt">
                {{ errors.id_wh_opt[0] }}
              </b-form-invalid-feedback>
            </b-form-group>

            <v-select
              multiple
              v-model="form.selected_for"
              label="name"
              :reduce="opt => opt.id"
              :options="optfor"
              v-if="optfor.length > 0"
            />
            <b-form-group class="my-2" label="">
              <b-form-checkbox
                v-model="form.active"
                :value="true"
                :unchecked-value="false"
              >
                {{ translations_ref.active }}
              </b-form-checkbox>
              <b-form-invalid-feedback v-if="errors.active">
                {{ errors.active[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
          </b-col>
        </b-form>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
import InputDayweek from "./InputDayweek.vue";
export default {
  components: { InputDayweek },
  props: {
    indexWorkingHour: {
      type: Number,
      default: null
    },
    errors: {
      type: Object,
      default: {}
    }
  },
  data() {
    return {
      form: {
        name: "",
        time_in: null,
        time_out: null,
        holiday_rule: false,
        working_days: [],
        id_wh_opt: null,
        selected_for: [],
        active: true
      },
      options: [],
      optfor: [],
      default_id_wh_opt: null,
      default_selected_for: [],
      id_form: null,
      modalTitle: "",
      isModalFormBusy: false,
      translations_ref: this.$page.translations_ref,
    };
  },
  watch: {
    "form.id_wh_opt": function(newVal) {
      this.getDataOptFor();
    }
  },
  methods: {
    getData() {
      this.getDataWorkingHourOpt().then(() => {
        if (this.indexWorkingHour !== null) {
          this.modalTitle = "Edit Working Hour";
          const refholiday_item = this.$page.dataWorkingHours.data[
            this.indexWorkingHour
          ];
          this.id_form = refholiday_item.id;
          this.form = Object.assign({}, this.form, {
            name: refholiday_item.name,
            time_in: refholiday_item.time_in,
            time_out: refholiday_item.time_out,
            holiday_rule: refholiday_item.holiday_rule,
            working_days: refholiday_item.working_days,
            id_wh_opt: refholiday_item.id_wh_opt,
            selected_for: refholiday_item.selected_for,
            active: refholiday_item.active
          });
          this.default_selected_for = this.form.selected_for;
          this.default_id_wh_opt = this.form.id_wh_opt;
          this.getDataOptFor();
        } else {
          this.modalTitle = "Add New Working Hour";
        }
      });
    },
    handleOkSubmissionType(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitSubmissionType();
    },
    resetModalSubmissionType() {
      this.form = {
        name: "",
        time_in: null,
        time_out: null,
        holiday_rule: false,
        working_days: [],
        id_wh_opt: null,
        selected_for: [],
        active: true
      };
      this.optfor = [];
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmitSubmissionType() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(
            route("attendance.refWorkingHour.update", this.id_form),
            this.form
          )
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-working-hour");
                this.resetModalSubmissionType();
              });
            }
          });
      } else {
        this.$inertia
          .post(route("attendance.refWorkingHour.store"), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-working-hour");
                this.resetModalSubmissionType();
              });
            }
          });
      }
    },

    getDataOptFor: async function() {
      if (this.form.id_wh_opt == null) return;
      this.optfor = [];
      this.form.selected_for =
        this.default_id_wh_opt == this.form.id_wh_opt
          ? this.default_selected_for
          : [];
      if ([1].includes(this.form.id_wh_opt)) {
        return;
      }
      const selected_opt = this.options.find(
        opt => opt.id == this.form.id_wh_opt
      );
      const res = await axios.get(route(selected_opt.route));
      this.optfor = [...res.data.data];
    },
    getDataWorkingHourOpt: async function() {
      const res = await axios.get(route("ref.working-hour-opt"));
      this.options = [...res.data.data];
    }
  }
};
</script>
