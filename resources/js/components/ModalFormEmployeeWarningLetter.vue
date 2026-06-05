<template>
  <div>
    <b-modal
      id="modal-form-employee-warning-letter"
      :title="modalTitle"
      :ok-title="okTitle"
      :cancel-title="cancelTitle"
      @show="getData"
      @ok="handleOK"
      @hidden="resetModalWarningLetter"
      no-close-on-backdrop
      :ok-disabled="isModalFormBusy"
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmit">
          <b-col col lg="12" md="auto">
            <b-form-group label="Select Employee">
              <v-select
                placeholder="Employee"
                label="name"
                :options="dataEmployees"
                :reduce="(employee) => employee.id"
                v-model="form.id_employee"
                required
                :disabled="employee ? true : false"
              ></v-select>
              <!-- <b-form-invalid-feedback v-if="errors.title">
                    {{ errors.title[0] }}
                  </b-form-invalid-feedback> -->
            </b-form-group>
            <b-form-group
              label="Category"
              label-for="input-title"
              :invalid-feedback="
                errors.id_warning_letter_category
                  ? errors.id_warning_letter_category[0]
                  : ''
              "
              :state="errors.id_warning_letter_category ? false : null"
            >
              <v-select
                label="name"
                placeholder="warning letter category"
                :options="warningLetterCategories"
                :reduce="(warningLetterCategory) => warningLetterCategory.id"
                v-model="form.id_warning_letter_category"
              ></v-select>
            </b-form-group>
            <b-form-group
              label="From"
              :invalid-feedback="
                errors.active_from ? errors.active_from[0] : ''
              "
              :state="errors.active_from ? false : null"
            >
              <b-input-group>
                <date-picker
                  v-model="form.active_from"
                  :input-class="
                    !errors.active_from
                      ? 'form-control'
                      : 'form-control is-invalid'
                  "
                  placeholder="Active From"
                  valueType="format"
                  style="width: 700px"
                ></date-picker>
              </b-input-group>
            </b-form-group>
            <b-form-group
              label="Until"
              :invalid-feedback="
                errors.active_until ? errors.active_until[0] : ''
              "
              :state="errors.active_until ? false : null"
            >
              <b-input-group>
                <date-picker
                  v-model="form.active_until"
                  :input-class="
                    !errors.active_until
                      ? 'form-control'
                      : 'form-control is-invalid'
                  "
                  placeholder="Active Until"
                  valueType="format"
                  disabled
                  style="width: 700px"
                ></date-picker>
              </b-input-group>
              <!-- <b-form-invalid-feedback v-if="errors.active_from">
                {{ errors.active_from[0] }}
              </b-form-invalid-feedback> -->
            </b-form-group>
            <b-form-group
              label="Warning Messages"
              :invalid-feedback="
                errors.warning_list ? errors.warning_list[0] : ''
              "
              :state="errors.warning_list ? false : null"
            >
              <b-list-group class="pb-2">
                <b-list-group-item
                  v-for="(list, index) in form.warning_list"
                  :key="index"
                  class="d-flex justify-content-between align-items-center"
                  >{{ list }}
                  <b-button
                    @click="removeWarningList(index)"
                    variant="outline-secondary"
                    size="sm"
                  >
                    <i class="fa fa-times" aria-hidden="true"></i>
                  </b-button>
                </b-list-group-item>
              </b-list-group>
              <b-form-invalid-feedback v-if="errors.warning_list">
                {{ errors.warning_list[0] }}
              </b-form-invalid-feedback>
              <b-input-group>
                <b-form-input
                  type="text"
                  placeholder="input message here..."
                  @keydown.enter="appendToWarningList"
                  v-model="text_warning_list"
                ></b-form-input>
                <b-input-group-append>
                  <b-button
                    @click.prevent="appendToWarningList"
                    :disabled="!text_warning_list"
                    variant="outline-secondary"
                  >
                    <b-icon icon="plus" />
                  </b-button>
                </b-input-group-append>
              </b-input-group>
            </b-form-group>
            <b-form-group>
              <b-form-checkbox
                id="checkbox-2"
                v-model="form.publish"
                name="checkbox-2"
                :value="true"
                :unchecked-value="false"
              >
                Publish
              </b-form-checkbox>
            </b-form-group>
            <b-form-group>
              <b-form-checkbox
                id="checkbox-1"
                v-model="form.is_active"
                name="checkbox-1"
                :value="true"
                :unchecked-value="false"
                :disabled="!form.publish"
              >
                Active
              </b-form-checkbox>
              <div v-if="form.is_active" class="py-2">
                <b-alert variant="warning" show
                  >This will deactivate the status on the warning letter
                  list.</b-alert
                >
              </div>
            </b-form-group>
            <a
              v-if="form.id_employee"
              :href="
                route($page.__previewEditEmailPunishment, {
                  employee: employee ? employee.id : form.id_employee,
                  title: selected_warning_letter_category
                    ? selected_warning_letter_category.name
                    : '???',
                  position: employee
                    ? employee.position_now.position.position_name
                    : '',
                  message_detail: form.warning_list,
                  active_from: form.active_from,
                  active_until: form.active_until,
                  active_month: selected_warning_letter_category
                    ? selected_warning_letter_category.active_month
                    : '???',
                  doc_no: form.doc_no ? form.doc_no : 'HR-PNSMT/XXXXX/XXXX',
                })
              "
              target="_blank"
              class="btn btn-outline-secondary"
              >preview <b-icon icon="eye"></b-icon
            ></a>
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
    employee: {
      type: Object,
      default: {},
    },
    errors: {
      type: Object,
      default: {},
    },
    disableSelectEmployee: {
      type: Boolean,
      default: false,
    },
  },
  data() {
    return {
      form: {},
      defaultForm: {
        id_warning_letter_category: null,
        active_from: null,
        active_until: null,
        id_employee: this.employee?.id ?? null,
        is_active: false,
        publish: false,
        warning_list: [],
        doc_no: "",
      },
      text_warning_list: "",
      modalTitle: "",
      okTitle: "",
      cancelTitle: this.$page.translations_wl.cancel,
      isModalFormBusy: false,
      translations_wl: this.$page.translations_wl,
      url_get_wl_categories: "ref.warning-letter-categories",
      warningLetterCategories: [],
      url_get_employee: "ref.employee-select",
      dataEmployees: [],
    };
  },
  watch: {
    form: {
      handler: function (newValue) {
        if (!this.form.publish) {
          this.form.is_active = false;
        }

        if (this.form.id_warning_letter_category == null) {
          this.form.active_until = null;
          return;
        }
        if (this.form.active_from == null) {
          this.form.active_until = null;
          return;
        }
        this.form.active_until = moment(this.form.active_from)
          .add(this.selected_warning_letter_category.active_month, "months")
          .format("YYYY-MM-DD");
      },
      deep: true,
    },
  },
  computed: {
    selected_warning_letter_category: function () {
      if (this.form.id_warning_letter_category == null) return null;
      return this.warningLetterCategories.find(
        (wlc) => wlc.id === this.form.id_warning_letter_category
      );
    },
  },
  mounted() {
    this.form = { ...this.defaultForm };
    this.isModalFormBusy = true;
    Promise.all([this.getWarningLetterCategories(), this.getEmployees()]).then(
      (results) => {
        this.warningLetterCategories = [...results[0].data.data];
        this.dataEmployees = [...results[1].data.data];
        this.isModalFormBusy = false;
      }
    );
  },

  methods: {
    getData() {
      if (this.indexWarningLetter !== null) {
        this.modalTitle = this.translations_wl.modal_edit_title;
        this.okTitle = this.translations_wl.save;
        const warning_letter =
          this.$page.warningLetter.data[this.indexWarningLetter];
        this.id_form = warning_letter.id;

        this.form = Object.assign({}, this.form, {
          id_warning_letter_category: warning_letter.id_warning_letter_category,
          active_from: warning_letter.active_from,
          active_until: warning_letter.active_until,
          warning_list: warning_letter.warning_list,
          id_employee: warning_letter.id_employee,
          is_active: warning_letter.is_active,
          publish: warning_letter.published_at ? true : false,
          doc_no: warning_letter.doc_no,
        });
      } else {
        this.modalTitle = this.translations_wl.modal_create_title;
        this.okTitle = this.translations_wl.save;
      }
    },
    getWarningLetterCategories() {
      return axios.get(route(this.url_get_wl_categories));
    },
    handleOK(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmit();
    },
    resetModalWarningLetter() {
      this.form = { ...this.defaultForm };
      this.id_form = null;
      this.$page.errors = {};
    },
    handleSubmit() {
      this.isModalFormBusy = true;
      if (this.id_form) {
        this.$inertia
          .put(route("employee.warning-letter.update", this.id_form), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-employee-warning-letter");
                this.resetModalWarningLetter();
              });
            }
          });
      } else {
        this.$inertia
          .post(route("employee.warning-letter.store"), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-employee-warning-letter");
                this.resetModalWarningLetter();
              });
            }
          });
      }
    },

    appendToWarningList() {
      if (!this.text_warning_list) return;
      console.log(this.form.warning_list);
      this.form.warning_list = [
        ...this.form.warning_list,
        this.text_warning_list,
      ];
      this.text_warning_list = "";
    },

    removeWarningList(i) {
      this.form.warning_list = this.form.warning_list.filter(
        (wl, index) => index !== i
      );
    },

    getEmployees() {
      return axios.get(route(this.url_get_employee));
    },
  },
};
</script>
