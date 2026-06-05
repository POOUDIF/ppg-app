<template>
  <b-modal
    id="modal-terminate"
    ref="modal"
    :title="title"
    @show="resetModal"
    @hidden="actionHideModal"
    @ok="handleOk"
  >
    <form ref="form" @submit.stop.prevent="handleSubmit">
      <p>{{ caption }}</p>
      <b-form-group label-for="name-input">
        <label for="terminate-datepicker">Choose a Date</label>
        <b-form-datepicker
          id="terminate-datepicker"
          :date-format-options="{
            year: 'numeric',
            month: 'numeric',
            day: 'numeric'
          }"
          locale="id"
          v-model="terminate_date"
          class="mb-2"
        ></b-form-datepicker>
      </b-form-group>
      <b-form-group label-for="name-input" v-if="dataSubordinate.length > 0">
        <b-alert show class="mb-2" variant="warning"
          >This employee has several subordinates, please assign a new
          supervisor!</b-alert
        >
        <label>Choose a New Supervisor</label>
        <v-select
          label="name"
          placeholder="-- Select Supervisor --"
          :options="dataEmployees"
          v-model="id_supervisor"
          :reduce="employee => employee.id"
        >
        </v-select>
      </b-form-group>
    </form>
    <template #modal-footer="{ ok, hide }">
      <b-button size="sm" variant="secondary" @click="hide('forget')">
        Cancel
      </b-button>
      <b-button size="sm" variant="danger" @click="ok()"> TERMINATE </b-button>
    </template>
  </b-modal>
</template>
<script>
export default {
  props: ["title", "caption", "idItemClicked", "dataSubordinate"],
  data() {
    return {
      useMessage: false,
      terminate_date: "",
      dataEmployees: [],
      id_supervisor: null
    };
  },
  async mounted() {
    const res = await this.getEmployees();
    this.dataEmployees = [{ id: 0, name: "-- default --" }, ...res.data.data];
  },
  methods: {
    async getEmployees() {
      return await axios.get(route("ref.employee-select"));
    },
    actionHideModal() {
      this.$emit("handleHidden", true);
      this.resetModal();
    },
    resetModal() {
      this.terminate_date = "";
      this.useMessage = false;
      this.id_supervisor = null;
    },
    handleOk(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmit();
    },
    handleSubmit() {
      this.$emit("handleOk", {
        id: this.idItemClicked,
        terminated_at: this.terminate_date,
        data_subordinate: this.dataSubordinate,
        id_new_supervisor: this.id_supervisor
      });
      // Hide the modal manually
      this.$nextTick(() => {
        this.$bvModal.hide("modal-terminate");
      });
    }
  }
};
</script>
