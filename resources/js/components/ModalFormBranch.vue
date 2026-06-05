<template>
  <div>
    <b-modal
      id="modal-form-branch"
      :title="modalTitle"
      :ok-title="translationsBranch.save"
      :cancel-title="translationsBranch.cancel"
      @show="getData"
      @ok="handleOkSubmissionType"
      @hidden="resetModalBranch"
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitBranch">
          <b-col col lg="12" md="auto">
            <b-form-group :label="translationsBranch.name">
              <b-form-input
                type="text"
                v-model="form.branch_name"
                :state="errors.branch_name ? false : null"
                :placeholder="translationsBranch.name"
                trim
              ></b-form-input>
              <b-form-invalid-feedback v-if="errors.branch_name">
                {{ errors.branch_name[0] }}
              </b-form-invalid-feedback>
            </b-form-group>
            <b-form-group :label="translationsBranch.is_head">
              <b-form-checkbox
                id="checkbox-1"
                v-model="form.is_head"
                name="checkbox-1"
                :value="true"
                :unchecked-value="false"
                class="mb-2"
              >
                {{ translationsBranch.yes }}
              </b-form-checkbox>
              <b-form-invalid-feedback v-if="errors.is_head">
                {{ errors.is_head[0] }}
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
    indexBranch: {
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
        branch_name: "",
        is_head: false,
      },
      id_form: null,
      modalTitle: "",
      isModalFormBusy: false,
      translationsBranch: this.$page.translationsBranch,
    };
  },
  methods: {
    getData() {
      if (this.indexBranch !== null) {
        this.modalTitle = "Edit Branch Offices";
        const branch_item = this.$page.dataBranch.data[this.indexBranch];
        this.id_form = branch_item.id;
        this.form = Object.assign({}, this.form, {
          branch_name: branch_item.branch_name,
          is_head: branch_item.is_head,
        });
      } else {
        this.modalTitle = "Add New Branch";
      }
    },
    handleOkSubmissionType(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitBranch();
    },
    resetModalBranch() {
      this.form = {
        branch_name: "",
        is_head: "",
      };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmitBranch() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(route("branch.update", this.id_form), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-branch");
                this.resetModalBranch();
              });
            }
          });
      } else {
        this.$inertia.post(route("branch.store"), this.form).then(() => {
          this.isModalFormBusy = false;
          if (Object.entries(this.errors).length === 0) {
            this.$nextTick(() => {
              this.$bvModal.hide("modal-form-branch");
              this.resetModalBranch();
            });
          }
        });
      }
    },
  },
};
</script>
