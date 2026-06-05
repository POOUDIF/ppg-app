<template>
  <div>
    <b-modal
      id="modal-prevent-closing"
      ref="modal"
      :title="modalTitle"
      @show="getData"
      @hidden="resetModal"
      :ok-title="translations_emp.save"
      :cancel-title="translations_emp.cancel"
      @ok="handleOk"
    >
      <form ref="form" @submit.stop.prevent="handleSubmit">
        <b-form-group
          id="input-group-title"
          :label="translations_emp.branch"
          label-for="input-title"
          :invalid-feedback="errors.id_branch ? errors.id_branch[0] : ''"
          :state="errors.id_branch ? false : null"
        >
          <v-select
            label="branch_name"
            :placeholder="translations_emp.placeholder_branch"
            :options="dataBranch"
            v-model="form.id_branch"
            :reduce="(branch) => branch.id"
            :required="!form.id_branch"
          ></v-select>
        </b-form-group>
        <b-form-group
          id="input-group-title"
          :label="translations_emp.position"
          label-for="input-title"
          :invalid-feedback="errors.id_position ? errors.id_position[0] : ''"
          :state="errors.id_position ? false : null"
        >
          <v-select
            label="position_name"
            :placeholder="translations_emp.placeholder_position"
            :options="dataPosition"
            v-model="form.id_position"
            :reduce="(position) => position.id"
            :required="!form.id_position"
          ></v-select>
        </b-form-group>
        <b-form-group
          id="input-group-title"
          :label="translations_emp.start_date"
          label-for="input-title"
          :invalid-feedback="errors.year_started ? errors.year_started[0] : ''"
          :state="errors.year_started ? false : null"
        >
          <b-form-datepicker
            id="yearstarted-datepicker"
            v-model="form.year_started"
            :placeholder="translations_emp.start_date"
            :date-format-options="{
              year: 'numeric',
              month: 'numeric',
              day: 'numeric',
            }"
            locale="id"
            :state="errors.year_started ? false : null"
            class="mb-2"
          ></b-form-datepicker>
        </b-form-group>
        <b-form-group
          id="input-group-title"
          :label="translations_emp.end_date"
          label-for="input-title"
          :invalid-feedback="
            errors.year_finished ? errors.year_finished[0] : ''
          "
          :state="errors.year_finished ? false : null"
        >
          <b-form-datepicker
            id="yearfinished-datepicker"
            :disabled="checkboxdatenow"
            v-model="form.year_finished"
            :placeholder="translations_emp.end_date"
            :date-format-options="{
              year: 'numeric',
              month: 'numeric',
              day: 'numeric',
            }"
            locale="id"
            :state="errors.year_finished ? false : null"
            class="mb-2"
          ></b-form-datepicker>
        </b-form-group>
        <b-form-checkbox
          id="checkbox-1"
          v-model="checkboxdatenow"
          name="checkbox-1"
          :value="true"
          :unchecked-value="false"
          class="mb-2"
        >
          {{ translations_emp.until_now }}
        </b-form-checkbox>

        <b-form-group class="mb-2" label="" label-for="checkbox-with-member">
          <b-form-checkbox
            id="checkbox-with-member"
            v-model="isCheckMultipleBranch"
            @change="onChangeMultipleBranch"
          >
            Multiple Branches Coverage
          </b-form-checkbox>
        </b-form-group>
        <b-form-group
          class="mb-2"
          v-if="isCheckMultipleBranch"
          label-for="input-branch-scope"
          :invalid-feedback="errors.branch_scope ? errors.branch_scope[0] : ''"
          :state="errors.branch_scope ? false : null"
        >
          <v-select
            label="branch_name"
            placeholder="-- Select Branch --"
            :options="dataBranch"
            :reduce="branch => branch.id"
            v-model="branch_scope"
            multiple
          >
          </v-select>
        </b-form-group>
      </form>
    </b-modal>
  </div>
</template>

<script>
export default {
  props: {
    dataBranch: {
      type: Array,
      default: []
    },
    dataPosition: {
      type: Array,
      default: []
    },
    errors: {
      type: Object,
      default: {}
    },
    indexEmpHistory: {
      type: Number,
      default: null
    }
  },
  watch: {
    checkboxdatenow: function(val) {
      if (val) {
        this.form.year_finished = null;
      } else {
        if (this.id_form)
          [(this.form.year_finished = this.bckup_year_finished)];
      }
    }
  },
  data() {
    return {
      form: {
        id_branch: null,
        id_position: null,
        year_started: null,
        year_finished: null,
        branch_scope: null
      },
      bckup_year_finished: null,
      checkboxdatenow: true,
      id_form: null,
      modalTitle: "",
      translations_emp: this.$page.translations_emp,
      isCheckMultipleBranch: false,
      branch_scope: []
    };
  },
  methods: {
    onChangeMultipleBranch() {
      if (!this.isCheckMultipleBranch) {
        this.branch_scope = [];
      } else {
        this.branch_scope = this.form.branch_scope;
      }
    },
    getData() {
      if (this.indexEmpHistory !== null) {
        this.modalTitle = this.$page.translations_emp.edit_history;
        const employeedetail_item =
          this.$page.employee_detail[this.indexEmpHistory];
        if (employeedetail_item.year_finished) {
          this.checkboxdatenow = false;
        }
        this.id_form = employeedetail_item.id;
        this.bckup_year_finished = employeedetail_item.year_finished;

        this.form = Object.assign({}, this.form, {
          id_branch: employeedetail_item.id_branch,
          id_position: employeedetail_item.id_position,
          year_started: employeedetail_item.year_started,
          year_finished: employeedetail_item.year_finished,
          branch_scope: employeedetail_item.branch_scope ?? []
        });

        if (this.form.branch_scope.length > 0) {
          this.branch_scope = this.form.branch_scope;
          this.isCheckMultipleBranch = true;
        }
      } else {
        this.modalTitle = this.$page.translations_emp.add + ' ' + this.$page.translations_emp.history;
      }
    },
    resetModal() {
      this.form = {
        id_branch: null,
        id_position: null,
        year_started: null,
        year_finished: null,
        branch_scope: null
      };
      this.branch_scope = [];
      this.id_form = null;
      this.checkboxdatenow = true;
      this.bckup_year_finished = null;
    },
    handleOk(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmit();
    },
    handleSubmit() {
      this.form.branch_scope = this.branch_scope;
      if (this.id_form) {
        this.$inertia
          .put(
            route("employee.history.update", [
              this.$page.userinfo.roles != "user"
                ? this.$page.employee.id
                : this.$page.userinfo.id_employee,
              this.id_form
            ]),
            this.form
          )
          .then(() => {
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-prevent-closing");
              });
            }
          });
      } else {
        this.$inertia
          .post(
            route(
              "employee.history.store",
              this.$page.userinfo.roles != "user"
                ? this.$page.employee.id
                : this.$page.userinfo.id_employee
            ),
            this.form
          )
          .then(() => {
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-prevent-closing");
              });
            }
          });
      }
      // this.$emit('')
      // Hide the modal manually
    }
  }
};
</script>
