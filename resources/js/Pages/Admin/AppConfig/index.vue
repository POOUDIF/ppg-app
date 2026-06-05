<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">App Config</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card no-body>
          <b-form @submit.prevent="submit">
            <b-card-body>
              <h5 class="font-weight-bold bg-light p-md-2 text-primary">
                General Config
              </h5>
              <b-row>
                <b-col md="4" class="pl-md-4">
                  <b-form-group
                    label="Email CC"
                    label-for="emailCc"
                    description="Separate multiple emails with commas"
                  >
                    <b-form-input
                      id="emailCc"
                      v-model="form.email_cc"
                      type="text"
                      placeholder="Enter email CC"
                      autocomplete="email"
                      @change="submit"
                    />
                  </b-form-group>
                </b-col>
                <b-col>
                  <p class="text-muted mb-sm-0">
                    <em
                      >Pengaturan alamat email untuk mendapatkan notifikasi dari
                      semua aktivitas HRIS.</em
                    >
                  </p>
                </b-col>
              </b-row>
              <h5 class="font-weight-bold bg-light p-md-2 text-primary">
                Leave Config
              </h5>
              <b-row>
                <b-col class="pl-md-4 p-md-2 mb-1">
                  <h6 class="text-primary">General</h6>
                  <hr class="my-0" />
                </b-col>
              </b-row>
              <b-col>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Approver Level"
                      :invalid-feedback="
                        errors.leave_lvl ? errors.leave_lvl[0] : ''
                      "
                      :state="errors.leave_lvl ? false : null"
                    >
                      <b-form-input
                        type="number"
                        name="leave"
                        placeholder="2"
                        v-model="form.leave_lvl"
                        :state="errors.leave_lvl ? false : null"
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em>Untuk mengatur Level approver pada Modul Leave.</em>
                    </p>
                  </b-col>
                </b-row>
              </b-col>
              <b-row>
                <b-col class="pl-md-4 p-md-2 mb-1">
                  <h6 class="text-primary">Annual Leave</h6>
                  <hr class="my-0" />
                </b-col>
              </b-row>
              <b-col>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Date Limit"
                      :invalid-feedback="
                        errors.leave_limit_anually
                          ? errors.leave_limit_anually[0]
                          : ''
                      "
                      description="input month and date"
                      :state="errors.leave_limit_anually ? false : null"
                    >
                      <b-form-input
                        type="text"
                        placeholder="05-01"
                        v-model="form.leave_limit_anually"
                        :state="errors.leave_limit_anually ? false : null"
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em
                        >Pengaturan batas akhir dalam satu periode leave annual
                        ex:05-01.</em
                      >
                    </p>
                  </b-col>
                </b-row>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Debt Limit"
                      :invalid-feedback="
                        errors.limit_leave ? errors.limit_leave[0] : ''
                      "
                      :state="errors.limit_leave ? false : null"
                    >
                      <b-form-input
                        type="number"
                        name="leave"
                        placeholder="-12"
                        v-model="form.limit_leave"
                        :state="errors.limit_leave ? false : null"
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em
                        >Pengaturan batas penggunaan hutang quota annual leave
                        yang dapat dipakai oleh user.</em
                      >
                    </p>
                  </b-col>
                </b-row>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Default Block Leave Quota"
                      :invalid-feedback="
                        errors.default_bl_quota
                          ? errors.default_bl_quota[0]
                          : ''
                      "
                      :state="errors.default_bl_quota ? false : null"
                    >
                      <b-form-input
                        type="number"
                        name="leave"
                        placeholder="-12"
                        v-model="form.default_bl_quota"
                        :state="errors.default_bl_quota ? false : null"
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em>Pengaturan default kuota block leave.</em>
                    </p>
                  </b-col>
                </b-row>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Default Annual Leave Quota"
                      :invalid-feedback="
                        errors.default_annual_leave_quota
                          ? errors.default_annual_leave_quota[0]
                          : ''
                      "
                      :state="errors.default_annual_leave_quota ? false : null"
                    >
                      <b-form-input
                        type="number"
                        name="annual_leave"
                        placeholder="12"
                        v-model="form.default_annual_leave_quota"
                        :state="
                          errors.default_annual_leave_quota ? false : null
                        "
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em>Pengaturan default kuota annual leave.</em>
                    </p>
                  </b-col>
                </b-row>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Default Annual Leave Quota BOD"
                      :invalid-feedback="
                        errors.default_annual_leave_quota_bod
                          ? errors.default_annual_leave_quota_bod[0]
                          : ''
                      "
                      :state="
                        errors.default_annual_leave_quota_bod ? false : null
                      "
                    >
                      <b-form-input
                        type="number"
                        name="annual_leave_bod"
                        placeholder="15"
                        v-model="form.default_annual_leave_quota_bod"
                        :state="
                          errors.default_annual_leave_quota_bod ? false : null
                        "
                        @change="submit"
                        trim
                      >
                      </b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em>Pengaturan default kuota annual leave BOD</em>
                    </p>
                  </b-col>
                </b-row>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label="Admin Branch Annual Leave Quota Setting Include Position"
                      :invalid-feedback="
                        errors.default_annual_leave_quota
                          ? errors.default_annual_leave_quota[0]
                          : ''
                      "
                      :state="errors.default_annual_leave_quota ? false : null"
                    >
                      <v-select
                        label="position_name"
                        placeholder="-- Select Position --"
                        multiple
                        v-model="form.annual_leave_position"
                        :reduce="(employee) => employee.id"
                        :required="!form.annual_leave_position"
                        :options="refPositions"
                        @option:selected="submit"
                        @option:deselected="submit"
                      ></v-select>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em
                        >Pengaturan employee posisi yang dapat diedit pada akses
                        role admin branch kuota annual leave.</em
                      >
                    </p>
                  </b-col>
                </b-row>
              </b-col>
              <b-row>
                <b-col class="pl-md-4 p-md-2 mb-1">
                  <h6 class="text-primary">Maternity Leave</h6>
                  <hr class="my-0" />
                </b-col>
              </b-row>
              <b-col>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Limit Leave"
                      :invalid-feedback="
                        errors.limit_leave_maternity
                          ? errors.limit_leave_maternity[0]
                          : ''
                      "
                      :state="errors.limit_leave_maternity ? false : null"
                    >
                      <b-form-input
                        type="number"
                        name="leave"
                        placeholder="ex: 30"
                        v-model="form.limit_leave_maternity"
                        :state="errors.limit_leave_maternity ? false : null"
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em
                        >Batas yang user boleh gunakan maternity leave dalam
                        sekali waktu.</em
                      >
                    </p>
                  </b-col>
                </b-row>
              </b-col>

              <b-row>
                <b-col class="pl-md-4 p-md-2 mb-1">
                  <h6 class="text-primary">Leave Outside Dependents</h6>
                  <hr class="my-0" />
                </b-col>
              </b-row>
              <b-col>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Interlude Months"
                      :invalid-feedback="
                        errors.outside_dependent_leave_interlude_months
                          ? errors.outside_dependent_leave_interlude_months[0]
                          : ''
                      "
                      :state="
                        errors.outside_dependent_leave_interlude_months
                          ? false
                          : null
                      "
                    >
                      <b-form-input
                        type="number"
                        name="leave"
                        placeholder="ex: 1"
                        v-model="form.outside_dependent_leave_interlude_months"
                        :state="
                          errors.outside_dependent_leave_interlude_months
                            ? false
                            : null
                        "
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em
                        >Pengaturan untuk jeda bulan untuk menggunakan annual
                        leave setelah selesai menggunakan cuti diluar
                        tanggungan.</em
                      >
                    </p>
                  </b-col>
                </b-row>
              </b-col>

              <h5 class="font-weight-bold mt-5 bg-light p-2 text-primary">
                Outpatient Config
              </h5>
              <b-col>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Approver Level"
                      :invalid-feedback="
                        errors.outpatient_lvl ? errors.outpatient_lvl[0] : ''
                      "
                      :state="errors.outpatient_lvl ? false : null"
                    >
                      <b-form-input
                        type="number"
                        name="leave"
                        placeholder="2"
                        v-model="form.outpatient_lvl"
                        :state="errors.outpatient_lvl ? false : null"
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em
                        >Untuk mengatur Level approver pada Modul
                        Outpatient.</em
                      >
                    </p>
                  </b-col>
                </b-row>
              </b-col>
              <b-col :cols="isMobileDevice() ? '12' : '4'" class="mb-4">
              </b-col>
              <h5 class="font-weight-bold mt-5 bg-light p-2 text-primary">
                Permit Config
              </h5>
              <b-col>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Approver Level"
                      :invalid-feedback="
                        errors.permit_lvl ? errors.permit_lvl[0] : ''
                      "
                      :state="errors.permit_lvl ? false : null"
                    >
                      <b-form-input
                        type="number"
                        name="permit"
                        placeholder="2"
                        v-model="form.permit_lvl"
                        :state="errors.permit_lvl ? false : null"
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em>Untuk mengatur Level approver pada Modul Permit.</em>
                    </p>
                  </b-col>
                </b-row>
              </b-col>
              <h5 class="font-weight-bold mt-5 bg-light p-2 text-primary">
                Attendance Config
              </h5>
              <b-col>
                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Check in/out Location Radius"
                      :invalid-feedback="
                        errors.attendance_location_radius
                          ? errors.attendance_location_radius[0]
                          : ''
                      "
                      :state="errors.attendance_location_radius ? false : null"
                    >
                      <b-form-input
                        type="number"
                        name="attendance_location_radius"
                        placeholder="50"
                        v-model="form.attendance_location_radius"
                        :state="
                          errors.attendance_location_radius ? false : null
                        "
                        @change="submit"
                        trim
                      >
                      </b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em
                        >Pengaturan radius pada titik lokasi absensi untuk absen
                        langsung (tanpa selfie).</em
                      >
                    </p>
                  </b-col>
                </b-row>

                <b-row>
                  <b-col md="4" class="pl-md-4">
                    <b-form-group
                      label-cols="8"
                      label-cols-lg="10"
                      label="Limit Device"
                      :invalid-feedback="
                        errors.limit_device ? errors.limit_device[0] : ''
                      "
                      :state="errors.limit_device ? false : null"
                    >
                      <b-form-input
                        type="number"
                        name="limit_device"
                        placeholder="50"
                        v-model="form.limit_device"
                        :state="errors.limit_device ? false : null"
                        @change="submit"
                        trim
                      ></b-form-input>
                    </b-form-group>
                  </b-col>
                  <b-col>
                    <p class="text-muted mb-sm-0">
                      <em
                        >Limit register device yang digunakan untuk absensi
                        kehadiran.</em
                      >
                    </p>
                  </b-col>
                </b-row>
              </b-col>
              <h5 class="font-weight-bold bg-light p-md-2 text-primary">
                Agenda Config
              </h5>
              <b-row>
                <b-col md="4" class="pl-md-4">
                  <b-form-group
                    label="Agenda Branch Rule"
                    :invalid-feedback="
                      errors.agenda_branch_rule
                        ? errors.agenda_branch_rule[0]
                        : ''
                    "
                    :state="errors.agenda_branch_rule ? false : null"
                  >
                    <v-select
                      label="branch_name"
                      placeholder="-- Select Branch --"
                      multiple
                      v-model="form.agenda_branch_rule"
                      :reduce="(employee) => employee.id"
                      :required="!form.agenda_branch_rule"
                      :options="refBranches"
                      @option:selected="submit"
                      @option:deselected="submit"
                    ></v-select>
                  </b-form-group>
                </b-col>
                <b-col>
                  <p class="text-muted mb-sm-0">
                    <em>Pengaturan cabang yang mendapatkan fitur agenda.</em>
                  </p>
                </b-col>
              </b-row>
              <b-row>
                <b-col md="4" class="pl-md-4">
                  <b-form-group
                    label="Agenda Position Rule"
                    :invalid-feedback="
                      errors.agenda_position_rule
                        ? errors.agenda_position_rule[0]
                        : ''
                    "
                    :state="errors.agenda_position_rule ? false : null"
                  >
                    <v-select
                      label="position_name"
                      placeholder="-- Select Position --"
                      multiple
                      v-model="form.agenda_position_rule"
                      :reduce="(employee) => employee.id"
                      :required="!form.agenda_position_rule"
                      :options="refPositions"
                      @option:selected="submit"
                      @option:deselected="submit"
                    ></v-select>
                  </b-form-group>
                </b-col>
                <b-col>
                  <p class="text-muted mb-sm-0">
                    <em
                      >Pengaturan jabatan karyawan yang dapat akses fitur
                      agenda.</em
                    >
                  </p>
                </b-col>
              </b-row>
              <h5 class="font-weight-bold bg-light p-md-2 text-primary">
                Warning Letter Config
              </h5>
              <b-row>
                <b-col md="4" class="pl-md-4">
                  <b-form-group
                    label-cols="8"
                    label-cols-lg="10"
                    label="Auto Publish & Send Email Warning Letter"
                    :invalid-feedback="
                      errors.wl_auto_publish_and_send_email
                        ? errors.wl_auto_publish_and_send_email[0]
                        : ''
                    "
                    :state="
                      errors.wl_auto_publish_and_send_email ? false : null
                    "
                  >
                    <b-form-checkbox
                      switch
                      size="lg"
                      v-model="form.wl_auto_publish_and_send_email"
                      :state="
                        errors.wl_auto_publish_and_send_email ? false : null
                      "
                      :value="true"
                      :unchecked-value="false"
                      @change="submit"
                    >
                    </b-form-checkbox>
                  </b-form-group>
                </b-col>
                <b-col>
                  <p class="text-muted mb-sm-0">
                    <em
                      >Auto Publish dan kirim email ketik sistem telah selesai
                      me-generate warning letter</em
                    >
                  </p>
                </b-col>
              </b-row>
              <b-row>
                <b-col md="4" class="pl-md-4">
                  <b-form-group
                    label="Exclude Employee"
                    :invalid-feedback="
                      errors.wl_exclude_employee
                        ? errors.wl_exclude_employee[0]
                        : ''
                    "
                    :state="errors.wl_exclude_employee ? false : null"
                  >
                    <v-select
                      label="name"
                      placeholder="-- Select Employee --"
                      multiple
                      v-model="form.wl_exclude_employee"
                      :reduce="(employee) => employee.id"
                      :required="!form.wl_exclude_employee"
                      :options="employees.data"
                      @option:selected="submit"
                      @option:deselected="submit"
                    ></v-select>
                  </b-form-group>
                </b-col>
                <b-col>
                  <p class="text-muted mb-sm-0">
                    <em
                      >Pengaturan pengecualian karyawan untuk otomatis review
                      attendace warning letter.</em
                    >
                  </p>
                </b-col>
              </b-row>

              <b-row>
                <b-col md="4" class="pl-md-4">
                  <b-form-group
                    label-cols="8"
                    label-cols-lg="10"
                    label="Min Foul Accumulate"
                    :invalid-feedback="
                      errors.attendance_foul_accumulate
                        ? errors.attendance_foul_accumulate[0]
                        : ''
                    "
                    :state="errors.attendance_foul_accumulate ? false : null"
                  >
                    <b-form-input
                      type="number"
                      name="attendance_foul_accumulate"
                      placeholder="50"
                      v-model="form.attendance_foul_accumulate"
                      :state="errors.attendance_foul_accumulate ? false : null"
                      @change="submit"
                      max="30"
                      min="0"
                      trim
                    ></b-form-input>
                  </b-form-group>
                </b-col>
                <b-col>
                  <p class="text-muted mb-sm-0">
                    <em
                      >Batas minimal akumulasi pelanggaran dalam satu periode
                      review kehadiran sehingga terhitung punishment.</em
                    >
                  </p>
                </b-col>
              </b-row>

              <b-row>
                <b-col md="4" class="pl-md-4">
                  <b-form-group
                    label-cols="8"
                    label-cols-lg="10"
                    label="Max Late tolerance"
                    :invalid-feedback="
                      errors.wl_max_late_tolerance
                        ? errors.wl_max_late_tolerance[0]
                        : ''
                    "
                    :state="errors.wl_max_late_tolerance ? false : null"
                  >
                    <b-form-input
                      type="number"
                      name="wl_max_late_tolerance"
                      placeholder="50"
                      max="60"
                      min="0"
                      v-model="form.wl_max_late_tolerance"
                      :state="errors.wl_max_late_tolerance ? false : null"
                      @change="submit"
                      trim
                    ></b-form-input>
                  </b-form-group>
                </b-col>
                <b-col>
                  <p class="text-muted mb-sm-0">
                    <em
                      >Maksimal toleransi keterlambatan pegawai dari jam masuk
                      (dalam menit)</em
                    >
                  </p>
                </b-col>
              </b-row>
              <h5 class="font-weight-bold bg-light p-md-2 text-primary">
                Overtime
              </h5>
              <b-row>
                <b-col md="4" class="pl-md-4">
                  <b-form-group
                    label="Overtime Include Position"
                    :invalid-feedback="
                      errors.overtime_employee_position
                        ? errors.overtime_employee_position[0]
                        : ''
                    "
                    :state="errors.overtime_employee_position ? false : null"
                  >
                    <v-select
                      label="position_name"
                      placeholder="-- Select Position --"
                      multiple
                      v-model="form.overtime_employee_position"
                      :reduce="(employee) => employee.id"
                      :required="form.overtime_employee_position.length === 0"
                      :options="refPositions"
                      @option:selected="submit"
                      @option:deselected="submit"
                    ></v-select>
                  </b-form-group>
                </b-col>
                <b-col>
                  <p class="text-muted mb-sm-0">
                    <em
                      >Pengaturan pengecualian karyawan untuk fitur
                      overtime.</em
                    >
                  </p>
                </b-col>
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
    "breadcrumbItems",
    "errors",
    "dataAppConfig",
    "refPositions",
    "refBranches",
    "employees",
  ],
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
  },
  data: () => {
    return {
      submitState: false,
      form: {
        outpatient_lvl: 1,
        leave_lvl: 1,
        permit_lvl: 1,
        limit_leave: -3,
        default_bl_quota: 5,
        default_annual_leave_quota: 12,
        attendance_location_radius: 50,
        limit_device: 3,
        outside_dependent_leave_interlude_months: 1,
        annual_leave_position: [],
        email_cc: "",
        agenda_branch_rule: [],
        agenda_position_rule: [],
        wl_exclude_employee: [],
        attendance_foul_accumulate: 0,
        wl_max_late_tolerance: 0,
        wl_auto_publish_and_send_email: false,
        overtime_employee_position: [],
      },
      __update: "app-config.update",
    };
  },
  mounted() {
    this.form = { ...this.dataAppConfig };
  },
  created() {
    this.submit = _.debounce(this.submit, 1000);
  },
  methods: {
    submit() {
      this.$inertia.post(this.route(this.__update), this.form);
    },
  },
};
</script>
