<template>
  <div>
    <b-modal
      id="modal-form-training"
      title="Add Employee Training"
      ok-title="Add"
      @ok="handleOk"
      @hidden="resetModal"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmit">
          <b-card-body>
            <b-col col md="auto">
              <b-form-group label="Vendor Name:">
                <b-form-input
                  type="text"
                  name="vendor_name"
                  v-model="form.name"
                  :state="errors.name ? false : null"
                  placeholder="Vendor Name"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.name">
                  {{ errors.name[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group label="Training Topic:">
                <b-form-input
                  type="text"
                  name="topic"
                  v-model="form.topic"
                  :state="errors.topic ? false : null"
                  placeholder="Training Topic"
                  trim
                ></b-form-input>
                <b-form-invalid-feedback v-if="errors.topic">
                  {{ errors.topic[0] }}
                </b-form-invalid-feedback>
              </b-form-group>
              <b-form-group label="Training Date:">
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
              <b-form-group label="Amount:">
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
        total: 0,
        details: [],
      },
    };
  },
  methods: {
    handleOk(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmit();
    },
    resetModal() {
      this.form = {
        name: "",
        topic: "",
        date: null,
        amount: 0,
      };
      this.errors = {};
    },
    handleSubmit() {
      this.isModalFormBusy = true;
      axios
        .post(route(this.url, this.id_employee), this.form)
        .then((response) => {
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
