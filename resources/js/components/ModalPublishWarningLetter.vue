<template>
  <div>
    <b-modal
      id="modal-publish-warning-letter"
      :title="modalTitle"
      :ok-title="okTitle"
      :cancel-title="cancelTitle"
      @ok="handleOK"
      @show="getData"
      @hidden="resetModalWarningLetter"
      no-close-on-backdrop
      centered
      :ok-disabled="isModalFormBusy"
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmit">
          <p>
            {{ translations_wl.msg_publish }}

            <b>{{ warning_letter.doc_no }}</b>
          </p>
          <b-col col lg="12" md="auto">
            <b-form-group>
              <b-form-checkbox
                id="checkbox-1"
                v-model="form.is_active"
                name="checkbox-1"
                :value="true"
                :unchecked-value="false"
              >
                {{ translations_wl.checkbox_is_active }}
              </b-form-checkbox>
            </b-form-group>
            <div v-if="form.is_active" class="py-2">
              <b-alert variant="warning" show
                >{{ translations_wl.alert_checkbox_is_active }}
              </b-alert>
            </div>
          </b-col>
        </b-form>
      </b-overlay>
    </b-modal>
  </div>
</template>

<script>
export default {
  props: {
    indexWarningLetter: {
      type: Number,
      default: null,
    },
  },
  data() {
    return {
      form: {},
      defaultForm: {
        is_active: false,
      },
      text_warning_list: "",
      modalTitle: this.$page.translations_wl.modal_publish_title,
      okTitle: this.$page.translations_wl.yes,
      cancelTitle: this.$page.translations_wl.cancel,
      isModalFormBusy: false,
      translations_wl: this.$page.translations_wl,
      warning_letter: {},
    };
  },
  methods: {
    getData() {
      this.warning_letter =
        this.$page.warningLetter.data[this.indexWarningLetter];
      this.form = { ...this.defaultForm };
    },
    handleOK(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmit();
    },
    resetModalWarningLetter() {
      this.form = { ...this.defaultForm };
    },
    handleSubmit() {
      this.isModalFormBusy = true;
      this.$inertia
        .put(
          route("employee.warning-letter.publish", this.warning_letter.id),
          this.form
        )
        .then(() => {
          this.isModalFormBusy = false;
          this.$nextTick(() => {
            this.$bvModal.hide("modal-publish-warning-letter");
            this.resetModalWarningLetter();
          });
        });
    },
  },
};
</script>
