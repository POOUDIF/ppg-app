<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <!-- <b-button type="button" variant="dark" class="float-right">Delete</b-button> -->
    <b-button
      v-if="!form.terminated_at"
      type="button"
      variant="outline-danger"
      class="float-right mr-2"
      v-b-modal.modal-terminate
      >{{ translations_emp.terminate }}</b-button
    >
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_emp.emp_edit }} {{ form.nik }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card no-body>
          <b-form id="form" @submit.prevent="submit">
            <b-card-body>
              <h4>{{ translations_emp.personal_info }}</h4>
              <hr />
              <b-col col lg="6" md="auto">
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.firstname"
                  label-for="input-title"
                  :invalid-feedback="
                    errors.firstname ? errors.firstname[0] : ''
                  "
                  :state="errors.firstname ? false : null"
                >
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="firstname"
                    v-model="form.firstname"
                    :placeholder="translations_emp.firstname"
                    :state="errors.firstname ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.lastname"
                  label-for="input-title"
                  :invalid-feedback="errors.lastname ? errors.lastname[0] : ''"
                  :state="errors.lastname ? false : null"
                >
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="lastname"
                    v-model="form.lastname"
                    :placeholder="translations_emp.lastname"
                    :state="errors.lastname ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <!-- <b-form-group
                  id="input-group-title"
                  label="Title:"
                  label-for="input-title"
                  :invalid-feedback="errors.id_title ? errors.id_title[0] : ''"
                  :state="errors.id_title ? false : null"
                >
                  <v-select
                    label="title_name"
                    placeholder="-- Select Title --"
                    :options="dataTitle"
                    v-model="form.id_title"
                    :reduce="(title) => title.id"
                    :required="!form.id_title"
                  ></v-select>
                </b-form-group> -->
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.gender"
                  label-for="input-title"
                  :invalid-feedback="errors.gender ? errors.gender[0] : ''"
                  :state="errors.gender ? false : null"
                >
                  <b-form-select
                    v-model="form.gender"
                    :options="optGender"
                    :state="errors.gender ? false : null"
                  ></b-form-select>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  label="NIK:"
                  label-for="input-title"
                  :invalid-feedback="errors.nik ? errors.nik[0] : ''"
                  :state="errors.nik ? false : null"
                >
                  <b-form-input
                    id="input-title"
                    type="text"
                    name="nik"
                    v-model="form.nik"
                    placeholder="NIK"
                    :state="errors.nik ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.branch"
                  label-for="input-title"
                  :invalid-feedback="
                    errors.id_branch ? errors.id_branch[0] : ''
                  "
                  :state="errors.id_branch ? false : null"
                >
                  <v-select
                    label="branch_name"
                    :placeholder="translations_emp.placeholder_branch"
                    :options="dataBranch"
                    v-model="form.id_branch"
                    :reduce="branch => branch.id"
                    :required="!form.id_branch"
                  ></v-select>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.address"
                  label-for="input-title"
                  :invalid-feedback="errors.address ? errors.address[0] : ''"
                  :state="errors.address ? false : null"
                >
                  <b-form-textarea
                    id="address"
                    v-model="form.address"
                    placeholder="Enter address"
                    rows="3"
                    max-rows="6"
                  ></b-form-textarea>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.address + ' 2'"
                  label-for="input-title"
                  :invalid-feedback="
                    errors.address_two ? errors.address_two[0] : ''
                  "
                  :state="errors.address_two ? false : null"
                >
                  <b-form-textarea
                    id="address_two"
                    v-model="form.address_two"
                    placeholder="Enter address 2"
                    rows="3"
                    max-rows="6"
                  ></b-form-textarea>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  label="Email:"
                  label-for="input-title"
                  :invalid-feedback="errors.email ? errors.email[0] : ''"
                  :state="errors.email ? false : null"
                >
                  <b-form-input
                    id="input-title"
                    type="email"
                    name="email"
                    v-model="form.email"
                    placeholder="email"
                    :state="errors.email ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  label="Email 2:"
                  label-for="input-title"
                  :invalid-feedback="errors.email2 ? errors.email2[0] : ''"
                  :state="errors.email2 ? false : null"
                >
                  <b-form-input
                    id="input-title"
                    type="email"
                    name="email2"
                    v-model="form.email2"
                    placeholder="email2"
                    :state="errors.email2 ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.phone"
                  label-for="input-title"
                  :invalid-feedback="errors.mobile ? errors.mobile[0] : ''"
                  :state="errors.mobile ? false : null"
                >
                  <b-form-input
                    id="input-title"
                    type="tel"
                    name="mobile"
                    :placeholder="translations_emp.phone"
                    v-model="form.mobile"
                    :state="errors.mobile ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.telephone"
                  label-for="input-title"
                  :invalid-feedback="errors.phone ? errors.phone[0] : ''"
                  :state="errors.phone ? false : null"
                >
                  <b-form-input
                    id="input-title"
                    type="tel"
                    name="telp"
                    v-model="form.phone"
                    placeholder="telp"
                    :state="errors.phone ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.telephone + ' 2'"
                  label-for="input-title"
                  :invalid-feedback="
                    errors.phone_two ? errors.phone_two[0] : ''
                  "
                  :state="errors.phone_two ? false : null"
                >
                  <b-form-input
                    id="input-title"
                    type="tel"
                    name="telp"
                    v-model="form.phone_two"
                    placeholder="telp 2"
                    :state="errors.phone_two ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  id="input-group-title2"
                  :label="translations_emp.birth_date"
                  label-for="input-title2"
                  :invalid-feedback="
                    errors.date_of_birth ? errors.date_of_birth[0] : ''
                  "
                  :state="errors.date_of_birth ? false : null"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form_detail.date_of_birth"
                      :input-class="
                        !errors.date_of_birth
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :placeholder="translations_emp.placeholder_date"
                      valueType="format"
                      style="width: 768px"
                    ></date-picker>
                  </b-input-group>
                </b-form-group>
                <b-form-group
                  id="input-group-title"
                  :label="translations_emp.hired_date"
                  label-for="input-title"
                  :invalid-feedback="errors.hired_at ? errors.hired_at[0] : ''"
                  :state="errors.hired_at ? false : null"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form.hired_at"
                      :input-class="
                        !errors.hired_at
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :placeholder="translations_emp.placeholder_date"
                      valueType="format"
                      style="width: 768px"
                    ></date-picker>
                  </b-input-group>
                </b-form-group>
                <b-form-group
                  id="input-group-title3"
                  :label="translations_emp.permanent_date"
                  label-for="input-title3"
                  :invalid-feedback="
                    errors.permanent_at ? errors.permanent_at[0] : ''
                  "
                  :state="errors.permanent_at ? false : null"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form_detail.permanent_at"
                      :input-class="
                        !errors.permanent_at
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :placeholder="translations_emp.placeholder_date"
                      valueType="format"
                      style="width: 768px"
                    ></date-picker>
                  </b-input-group>
                </b-form-group>
                <b-form-group
                  :label="translations_emp.no_ktp"
                  :invalid-feedback="errors.no_ktp ? errors.no_ktp[0] : ''"
                  :state="errors.no_ktp ? false : null"
                >
                  <b-form-input
                    type="number"
                    name="ktp"
                    v-model="form_detail.no_ktp"
                    placeholder="xxxxxxxxxxxxxxxx"
                    :state="errors.no_ktp ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  :label="translations_emp.no_npwp"
                  :invalid-feedback="errors.no_npwp ? errors.no_npwp[0] : ''"
                  :state="errors.no_npwp ? false : null"
                >
                  <b-form-input
                    type="text"
                    name="no_npwp"
                    v-model="form_detail.no_npwp"
                    placeholder="xx.xxx.xxx.x-xxx.xxx"
                    :state="errors.no_npwp ? false : null"
                    trim
                    @keyup="
                      event =>
                        (form_detail.no_npwp = formatNpwp(event.target.value))
                    "
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  :label="translations_emp.no_bpjs"
                  :invalid-feedback="errors.no_bpjs ? errors.no_bpjs[0] : ''"
                  :state="errors.no_bpjs ? false : null"
                >
                  <b-form-input
                    type="number"
                    name="no_bpjs"
                    v-model="form_detail.no_bpjs"
                    placeholder="xxxxxxxxxxxx"
                    :state="errors.no_bpjs ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  :label="translations_emp.no_kpj"
                  :invalid-feedback="errors.no_kpj ? errors.no_kpj[0] : ''"
                  :state="errors.no_kpj ? false : null"
                >
                  <b-form-input
                    type="number"
                    name="kpj"
                    v-model="form_detail.no_kpj"
                    placeholder="xxxxxxxxxxxx"
                    :state="errors.no_kpj ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  :label="translations_emp.ptkp_status"
                  :invalid-feedback="
                    errors.ptkp_status ? errors.ptkp_status[0] : ''
                  "
                  :state="errors.ptkp_status ? false : null"
                >
                  <b-form-select
                    v-model="form_detail.ptkp_status"
                    :options="optStatus"
                    :state="errors.ptkp_status ? false : null"
                    placeholder="PTKP"
                  ></b-form-select>
                </b-form-group>
                <b-form-group
                  :label="translations_emp.no_rek"
                  :invalid-feedback="errors.no_rek ? errors.no_rek[0] : ''"
                  :state="errors.no_rek ? false : null"
                >
                  <b-form-input
                    type="number"
                    name="rek"
                    v-model="form_detail.no_rek"
                    placeholder="xxxxxxxxxxxx"
                    :state="errors.no_rek ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
              </b-col>
              <b-row align-h="center" class="mt-3">
                <b-button-group>
                  <b-button type="submit" variant="primary">Submit</b-button>
                  <b-button type="reset" variant="secondary">Reset</b-button>
                </b-button-group>
              </b-row>
            </b-card-body>
          </b-form>
        </b-card>
      </div>
    </div>
    <modal-form-terminate
      :title="translations_emp.terminate_modal"
      :caption="translations_emp.terminate_caption"
      :idItemClicked="form.id"
      :dataSubordinate="dataSubordinate"
      @handleOk="actionSubmitTerminate"
    />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormTerminate from "@/components/ModalFormTerminate";

export default {
  props: [
    "_token",
    "userinfo",
    "breadcrumbItems",
    "dataBranch",
    "dataEmployee",
    "dataPosition",
    "detailEmployee",
    "dataSubordinate",
    "employee_detail",
    "translations_emp",
    "errors",
    "__update",
    "__terminate",
    "__destroy_history"
  ],
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormTerminate
  },
  metaInfo: { title: "Edit Employee" },
  data: () => {
    return {
      submitState: false,
      optGender: [
        {
          value: "L",
          text: "Male"
        },
        {
          value: "P",
          text: "Female"
        }
      ],
      // tk0, tk1, tk2, k0, k1, k2, k3
      optStatus: [
        {
          value: "tk0",
          text: "TK0"
        },
        {
          value: "tk1",
          text: "TK1"
        },
        {
          value: "tk2",
          text: "TK2"
        },
        {
          value: "k0",
          text: "K0"
        },
        {
          value: "k1",
          text: "K1"
        },
        {
          value: "k2",
          text: "K2"
        },
        {
          value: "k3",
          text: "K3"
        }
      ],
      form: {},
      form_detail: {},
      itemClicked: null,
      tabIndexEmployee: 0
    };
  },
  beforeMount() {
    this.setLsTabEmployee();
  },
  mounted() {
    this.fillForm();
  },
  methods: {
    setLsTabEmployee() {
      if (this.$ls.get("tabIndexEmployee")) {
        this.tabIndexEmployee = this.$ls.get("tabIndexEmployee") - 1;
      }
    },
    activeTab(tabIndexEmployee) {
      this.tabIndexEmployee = tabIndexEmployee;
      this.$ls.set(
        "tabIndexEmployee",
        this.tabIndexEmployee + 1,
        60 * 60 * 1000
      );
    },
    submitDelete(id) {
      this.$inertia.delete(
        route(this.__destroy_history, [this.employee.id, id])
      );
    },
    showMsgBoxDeleteHistory: function(id) {
      this.$bvModal
        .msgBoxConfirm("Please confirm that you want to delete this history.", {
          title: "Please Confirm",
          size: "sm",
          buttonSize: "sm",
          okVariant: "danger",
          okTitle: "YES",
          cancelTitle: "NO",
          footerClass: "p-2",
          hideHeaderClose: false,
          centered: true
        })
        .then(value => value && this.submitDelete(id))
        .catch(err => {
          // An error occurred
        });
    },
    fillForm() {
      this.form = { ...this.dataEmployee };
      this.form_detail = { ...this.detailEmployee };
    },
    submit() {
      if (!this.submitState) {
        this.form.date_of_birth = this.form_detail.date_of_birth;
        this.form.permanent_at = this.form_detail.permanent_at;
        this.form.no_ktp = this.form_detail.no_ktp;
        this.form.no_npwp = this.form_detail.no_npwp;
        this.form.no_bpjs = this.form_detail.no_bpjs;
        this.form.no_rek = this.form_detail.no_rek;
        this.form.no_kpj = this.form_detail.no_kpj;
        this.form.ptkp_status = this.form_detail.ptkp_status;
        this.submitState = true;
        this.$inertia
          .put(this.route(this.__update, this.form.id), this.form)
          .then(() => (this.submitState = false));
      }
    },
    actionSubmitTerminate(data) {
      this.submitState = true;
      this.$inertia
        .put(this.route(this.__terminate, this.form.id), data)
        .then(() => (this.submitState = false));
    }
  }
};
</script>
