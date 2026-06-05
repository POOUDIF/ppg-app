<template>
  <div>
    <b-modal
      id="modal-form-branch-location"
      :title="modalTitle"
      ok-title="Save"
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
              label="Branch"
              label-for="input-title"
              :invalid-feedback="errors.id_branch ? errors.id_branch[0] : ''"
              :state="errors.id_branch ? false : null"
            >
              <v-select
                label="name"
                placeholder="-- Select Branch --"
                :options="dataBranches"
                :reduce="(branch) => branch.id"
                v-model="form.id_branch"
              >
              </v-select>
              <b-form-invalid-feedback v-if="errors.id_branch">
                {{ errors.id_branch[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group label="IP :">
              <b-form-input
                type="text"
                name="ip"
                v-model="form.ip"
                :state="errors.ip ? false : null"
                placeholder="IP"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.ip">
                {{ errors.ip[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group label="IPv6 :">
              <b-form-input
                type="text"
                name="ipv6"
                v-model="form.ipv6"
                :state="errors.ipv6 ? false : null"
                placeholder="IPv6"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.ipv6">
                {{ errors.ipv6[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group label="Latitude :">
              <b-form-input
                type="text"
                name="lat"
                v-model="form.lat"
                :state="errors.lat ? false : null"
                placeholder="Latitude"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.lat">
                {{ errors.lat[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group label="Longitude :">
              <b-form-input
                type="text"
                name="lng"
                v-model="form.lng"
                :state="errors.lng ? false : null"
                placeholder="Longitude"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.lng">
                {{ errors.lng[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group label="">
              <b-form-checkbox
                v-model="form.is_active"
                :value="true"
                :unchecked-value="false"
              >
                active
              </b-form-checkbox>
              <b-form-invalid-feedback v-if="errors.is_active">
                {{ errors.is_active[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
          </b-col>
        </b-form>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
export default {
  props: {
    indexBranchLocation: {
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
        id_branch: null,
        ip: "",
        ipv6: "",
        lat: "",
        lng: "",
        is_active: true,
      },
      modalTitle: "",
      isModalFormBusy: false,
      dataBranches: [],
      url_get_branch: "ref.branch",
    };
  },
  mounted() {
    Promise.all([this.getBranches()]).then((results) => {
      this.busy = false;
      this.dataBranches = [...results[0].data.data];
    });
    // this.selectedYear = new Date(Date.now()).getFullYear();
    // console.log(this.selectedYear)
    // this.changeSelected();
  },
  methods: {
    getBranches() {
      return axios.get(route(this.url_get_branch));
    },
    getData() {
      if (this.indexBranchLocation !== null) {
        this.modalTitle = "Edit Branch Location";
        const refbranchlocation_item =
          this.$page.dataBranchLocation.data[this.indexBranchLocation];
        this.id_form = refbranchlocation_item.id;
        this.form = Object.assign({}, this.form, {
          id_branch: refbranchlocation_item.id_branch,
          ip: refbranchlocation_item.ip,
          ipv6: refbranchlocation_item.ipv6,
          lat: refbranchlocation_item.lat,
          lng: refbranchlocation_item.lng,
          is_active: refbranchlocation_item.is_active,
        });
      } else {
        this.modalTitle = "Add Edit Branch Location";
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
        id_branch: null,
        ip: "",
        ipv6: "",
        lat: "",
        lng: "",
        is_active: true,
      };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmitSubmissionType() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(
            route("attendance.refBranchLocation.update", this.id_form),
            this.form
          )
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-branch-location");
                this.resetModalSubmissionType();
              });
            }
          });
      } else {
        this.$inertia
          .post(route("attendance.refBranchLocation.store"), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-branch-location");
                this.resetModalSubmissionType();
              });
            }
          });
      }
    },
  },
};
</script>
