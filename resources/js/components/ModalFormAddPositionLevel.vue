<template>
  <b-modal
    id="modal-add-position-level"
    ref="modal"
    title="Form Add Position Level"
    @show="loadData"
    @hidden="actionHideModal"
    @ok="handleOk"
    no-close-on-backdrop
  >
    <b-overlay
      :show="isModalFormBusy"
      opacity="0.6"
      spinner-small
      spinner-variant="primary"
    >
      <form ref="form" @submit.stop.prevent="handleSubmit">
        <b-form-group
          label="Choose Position"
          label-for="name-input"
          :invalid-feedback="errors.id_position ? errors.id_position[0] : ''"
          :state="errors.id_position ? false : null"
        >
          <v-select
            label="name"
            placeholder="-- Select Supervisor --"
            :options="dataPositions"
            v-model="id_position"
            :reduce="position => position.id"
          >
          </v-select>
          <b-form-invalid-feedback v-if="errors.id_position">
            {{ errors.id_position[0] }}
          </b-form-invalid-feedback>
        </b-form-group>
      </form>
    </b-overlay>
    <template #modal-footer="{ ok, hide }">
      <b-button size="sm" variant="secondary" @click="hide('forget')">
        Cancel
      </b-button>
      <b-button
        size="sm"
        variant="primary"
        @click="ok()"
        :disabled="!id_position"
      >
        Add
      </b-button>
    </template>
  </b-modal>
</template>
<script>
export default {
  data() {
    return {
      id_position: null,
      dataPositions: [],
      isModalFormBusy: false,
      url_add_data: "position-hierarchy.store",
      errors: {}
    };
  },
  methods: {
    async loadData() {
      this.isModalFormBusy = true;
      const res = await this.getPositions();
      this.dataPositions = [{ id: 0, name: "-- default --" }, ...res.data.data];
      this.isModalFormBusy = false;
    },
    async getPositions() {
      return await axios.get(route("ref.position-select-level"));
    },
    actionHideModal() {
      this.$emit("handleHidden", true);
      this.resetModal();
    },
    resetModal() {
      this.id_position = null;
    },
    handleOk(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmit();
    },
    handleSubmit() {
      this.isModalFormBusy = true;
      axios
        .post(route(this.url_add_data), { id_position: this.id_position })
        .then(response => {
          this.isModalFormBusy = false;
          this.$bvModal.hide("modal-add-position-level");
          this.$emit("on-created", response.data.position_level);

          if (response.data.status == 200) {
            this.pageFlashes.success = response.data.message;
          } else {
            this.pageFlashes.success = response.data.message;
          }
        })
        .catch(error => {
          if (error.response) {
            this.errors = { ...error.response.data.errors };
            this.isModalFormBusy = false;
          }
        });
    }
  }
};
</script>
