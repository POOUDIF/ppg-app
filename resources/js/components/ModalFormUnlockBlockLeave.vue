<template>
  <div>
    <b-modal
      id="modal-form-unlock-block-leave"
      :ok-title="translations_unlock.submit"
      :cancel-title="translations_unlock.cancel"
      @ok="handleOk"
      @show="getData"
      @hidden="resetModal"
      :hide-footer="isReadonly"
      no-close-on-backdrop
    >
      <template #modal-header="{ close }">
        <h5>
          {{ modalTitle }} <i class="fa-solid fa-unlock-keyhole fa-xs"></i>
        </h5>
        <button type="button" aria-label="Close" class="close" @click="close()">
          ×
        </button>
      </template>
      <b-col col v-if="isReadonly">
        <b-alert :show="form.status == 'approve'" variant="success"
          >{{ translations_unlock.req_approved }}</b-alert
        >
        <b-alert :show="form.status == 'submit'"
          >{{ translations_unlock.req_process }}</b-alert
        >
        <b-alert :show="form.status == 'reject'" variant="danger"
          >{{ translations_unlock.req_rejected }}</b-alert
        >
        <table class="table table-bordered mb-4">
          <tbody>
            <tr>
              <td>Approver</td>
              <td>{{ form.approver }}</td>
            </tr>
            <tr>
              <td colspan="2">
                <span class="font-weight-bold">{{ translations_unlock.msg }} : </span>
                {{ form.message }}
              </td>
            </tr>
          </tbody>
        </table>
      </b-col>
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitLeave">
          <b-col col lg="12" md="auto">
            <b-form-group
              :label="translations_unlock.amount"
              label-for="input-title"
              :invalid-feedback="
                errorsField.amount ? errorsField.amount[0] : ''
              "
              :state="errorsField.amount ? false : null"
            >
              <b-badge v-if="!isReadonly" class="mb-2" variant="success"
                >{{ translations_unlock.remaining }}: {{ remainsBlockLeave }} {{ translations_unlock.day }}</b-badge
              >
              <b-form-input
                id="input-title"
                type="number"
                name="amount"
                v-model="form.amount"
                :placeholder="translations_unlock.amount + ' ' + translations_unlock.day"
                :disabled="isReadonly"
                trim
                :state="errorsField.amount ? false : null"
              ></b-form-input>
            </b-form-group>
            <b-form-group
              :label="translations_unlock.reason"
              label-for="input-title"
              :invalid-feedback="
                errorsField.reason ? errorsField.reason[0] : ''
              "
              :state="errorsField.reason ? false : null"
            >
              <b-form-textarea
                id="input-title"
                type="text"
                name="reason"
                v-model="form.reason"
                :placeholder="translations_unlock.reason"
                rows="3"
                max-rows="6"
                :disabled="isReadonly"
                trim
                :state="errorsField.reason ? false : null"
              ></b-form-textarea>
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
    remainsBlockLeave: {
      type: Number,
      default: 0,
    },
    blockLeave: {
      type: Object,
      default() {
        return {};
      },
    },
    errorsData: {
      type: Object,
      default() {
        return {};
      },
    },
  },

  data() {
    return {
      form: {},
      isModalFormBusy: false,
      isReadonly: true,
      errorsField: {},
      modalTitle: this.$page.translations_leave.req_unlock_bl,
      translations_unlock: this.$page.translations_leave,
      url_propose_unlock_block_leave: "leave.block-leave.store",
    };
  },
  mounted() {},
  methods: {
    getData() {
      if (this.blockLeave) {
        const blockLeave = this.blockLeave;
        this.id_form = blockLeave.id;
        this.form = Object.assign({}, this.form, {
          amount: blockLeave.amount,
          reason: blockLeave.reason,
          approver: blockLeave.firstname.toUpperCase() + ' ' + blockLeave.lastname.toUpperCase(),
          message: blockLeave.msg,
          status: blockLeave.status,
        });
        this.isReadonly = true;
      } else {
        this.isReadonly = false;
      }
      this.modalTitle = this.isReadonly
        ? this.blockLeave.title
        : this.$page.translations_leave.req_unlock_bl;
    },
    resetModal() {
      this.form = {};
    },
    handleOk(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmitLeave();
    },
    handleSubmitLeave() {
      this.isModalFormBusy = true;
      this.form.id_d_emp_leave_quota = this.$page.empLeaveQuota.id;
      this.form.remainsBlockLeave = this.remainsBlockLeave;
      this.$inertia
        .post(route(this.url_propose_unlock_block_leave), this.form)
        .then(() => {
          this.isModalFormBusy = false;
          if (Object.entries(this.errorsData).length === 0) {
            this.$nextTick(() => {
              this.$bvModal.hide("modal-form-unlock-block-leave");
              this.resetModal();
            });
          } else {
            this.errorsField = { ...this.errorsData };
          }
        });
    },
  },
};
</script>

