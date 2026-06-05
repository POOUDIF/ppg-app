<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_emp.create + " " + translations_emp.employee }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card no-body>
          <b-form id="form" @submit.prevent="submit">
            <b-card-body>
              <b-col col lg="6" md="auto">
                <b-form-group
                  :label="translations_emp.firstname"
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
                  :label="translations_emp.lastname"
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

                  label="Title:"

                  :invalid-feedback="errors.title ? errors.title[0] : ''"
                  :state="errors.title ? false : null"
                >
                  <v-select
                    label="title_name"
                    placeholder="-- Select Title --"
                    :options="dataTitle"
                    v-model="form.title"
                    :reduce="(title) => title.id"
                    :required="!form.title"
                  ></v-select>
                </b-form-group> -->
                <b-form-group
                  :label="translations_emp.gender"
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
                  label="NIK:"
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
                  :label="translations_emp.branch"
                  :invalid-feedback="errors.branch ? errors.branch[0] : ''"
                  :state="errors.branch ? false : null"
                >
                  <v-select
                    label="branch_name"
                    :placeholder="translations_emp.placeholder_branch"
                    :options="dataBranch"
                    v-model="form.branch"
                    :reduce="branch => branch.id"
                    :required="!form.branch"
                  ></v-select>
                </b-form-group>
                <b-form-group
                  :label="translations_emp.address"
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
                  :label="translations_emp.address"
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
                  label="Email:"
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
                  label="Email 2:"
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
                  :label="translations_emp.phone"
                  :invalid-feedback="errors.mobile ? errors.mobile[0] : ''"
                  :state="errors.mobile ? false : null"
                >
                  <b-form-input
                    id="input-title"
                    type="tel"
                    name="mobile"
                    placeholder="mobile"
                    v-model="form.mobile"
                    :state="errors.mobile ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <b-form-group
                  :label="translations_emp.telephone"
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
                  :label="translations_emp.telephone"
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
                  :label="translations_emp.birth_date"
                  :invalid-feedback="
                    errors.date_of_birth ? errors.date_of_birth[0] : ''
                  "
                  :state="errors.date_of_birth ? false : null"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form.date_of_birth"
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
                  :label="translations_emp.hired_date"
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
                  :label="translations_emp.permanent_date"
                  :invalid-feedback="
                    errors.permanent_at ? errors.permanent_at[0] : ''
                  "
                  :state="errors.permanent_at ? false : null"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form.permanent_at"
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
                  :state="errors.id_card ? false : null"
                >
                  <b-form-input
                    type="number"
                    name="ktp"
                    v-model="form.no_ktp"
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
                    type="number"
                    name="no_npwp"
                    v-model="form.no_npwp"
                    placeholder="xx.xxx.xxx.x-xxx.xxx"
                    :state="errors.no_npwp ? false : null"
                    trim
                    @keyup="
                      event => (form.no_npwp = formatNpwp(event.target.value))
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
                    v-model="form.no_bpjs"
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
                    v-model="form.no_kpj"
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
                    v-model="form.ptkp_status"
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
                    v-model="form.no_rek"
                    placeholder="xxxxxxxxxxxx"
                    :state="errors.no_rek ? false : null"
                    trim
                  ></b-form-input>
                </b-form-group>
                <h5 class="py-2 mt-4 mb-2">{{ translations_emp.position }}</h5>
                <b-form-group
                  :label="translations_emp.branch"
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
                  :label="translations_emp.position"
                  :invalid-feedback="
                    errors.id_position ? errors.id_position[0] : ''
                  "
                  :state="errors.id_position ? false : null"
                >
                  <v-select
                    label="position_name"
                    :placeholder="translations_emp.placeholder_position"
                    :options="dataPosition"
                    v-model="form.id_position"
                    :reduce="position => position.id"
                    :required="!form.id_position"
                  ></v-select>
                </b-form-group>
                <b-form-group
                  :label="translations_emp.start_date"
                  :invalid-feedback="
                    errors.year_started ? errors.year_started[0] : ''
                  "
                  :state="errors.year_started ? false : null"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form.year_started"
                      :input-class="
                        !errors.year_started
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :placeholder="translations_emp.placeholder_date"
                      valueType="format"
                      style="width: 768px"
                    ></date-picker>
                  </b-input-group>
                </b-form-group>
                <b-form-checkbox
                  id="checkbox-1"
                  v-model="checkboxdatenow"
                  name="checkbox-1"
                  :value="false"
                  :unchecked-value="true"
                  class="mb-2"
                >
                  {{ translations_emp.contract }}
                </b-form-checkbox>
                <b-form-group
                  :label="translations_emp.end_date"
                  :invalid-feedback="
                    errors.year_finished ? errors.year_finished[0] : ''
                  "
                  :state="errors.year_finished ? false : null"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form.year_finished"
                      :disabled="checkboxdatenow"
                      :input-class="
                        !errors.year_finished
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :placeholder="translations_emp.placeholder_date"
                      valueType="format"
                      style="width: 768px"
                    ></date-picker>
                  </b-input-group>
                </b-form-group>
                <!-- <h5 class="py-2 mt-4 mb-2">{{ translations_emp.supervisor }}</h5>
                <b-form-group :label="translations_emp.supervisor" :invalid-feedback="errors.id_supervisor ? errors.id_supervisor[0] : ''"
                  :state="errors.id_supervisor ? false : null">
                  <v-select label="name" :placeholder="translations_emp.placeholder_spv" :options="dataEmployees"
                    v-model="form.id_supervisor" :reduce="(employee) => employee.id">
                  </v-select>
                </b-form-group> -->
              </b-col>
              <b-row align-h="center">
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
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";

export default {
  props: [
    "_token",
    "userinfo",
    "translations_emp",
    "breadcrumbItems",
    "dataBranch",
    "dataPosition",
    "errors",
    "__store"
  ],
  components: {
    Layout,
    FlashMsg,
    Breadcrumb
  },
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
      form: {
        branch: null,
        firstname: "",
        lastname: "",
        gender: "L",
        nik: "",
        address: "",
        address_two: "",
        email: "",
        mobile: "",
        phone: "",
        phone_two: "",
        hired_at: null,
        terminated_at: null,
        id_branch: null,
        id_position: null,
        year_started: null,
        year_finished: null,
        id_supervisor: null,
        id_card: null,
        no_npwp: null,
        no_bpjs: null,
        no_kpj: null,
        no_rek: null,
        ptkp_status: null
      },
      checkboxdatenow: true,
      dataEmployees: []
    };
  },
  watch: {
    checkboxdatenow: function(val) {
      if (!val) this.form.year_finished = null;
    },
    "form.branch": function(val) {
      this.form.id_branch = val;
    },
    "form.hired_at": function(val) {
      this.form.year_started = val;
    }
  },
  async mounted() {
    const res = await this.getEmployees();
    this.dataEmployees = [{ id: 0, name: "-- default --" }, ...res.data.data];
  },
  methods: {
    submit() {
      if (!this.submitState) {
        this.submitState = true;
        this.$inertia
          .post(this.route(this.__store), this.form)
          .then(() => (this.submitState = false));
      }
    },
    async getEmployees() {
      return await axios.get(route("ref.employee-select"));
    }
  }
};
</script>
