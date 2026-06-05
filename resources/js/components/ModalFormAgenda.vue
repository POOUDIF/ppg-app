<template>
  <div>
    <b-modal
      id="modal-form-employee-agenda"
      :title="modalTitle"
      :ok-title="okTitle"
      :cancel-title="cancelTitle"
      @ok="handleOkFormAgenda"
      @show="getData"
      :ok-disabled="okDisable || isModalFormBusy"
      @hidden="actionHideModal"
      size="lg"
      scrollable
      no-close-on-backdrop
    >
      <b-overlay
        :show="isModalFormBusy"
        opacity="0.6"
        spinner-small
        spinner-variant="primary"
      >
        <b-form ref="form" @submit.prevent="handleSubmitAgenda">
          <b-card-body>
            <b-col col lg="12" md="auto">
              <div>
                <!-- <b-form-group
                  :label="translate.date"
                  :invalid-feedback="
                    errors.agenda_date ? errors.agenda_date[0] : ''
                  "
                  :state="errors.agenda_date ? false : null"
                >
                  <b-input-group>
                    <date-picker
                      v-model="form.agenda_date"
                      :input-class="
                        !errors.agenda_date
                          ? 'form-control'
                          : 'form-control is-invalid'
                      "
                      :placeholder="translate.date"
                      valueType="format"
                      style="width: 700px"
                    ></date-picker>
                  </b-input-group>
                  <b-form-invalid-feedback v-if="errors.agenda_date">
                    {{ errors.agenda_date[0] }}
                  </b-form-invalid-feedback>
                </b-form-group> -->
              </div>
              <b-form-group
                :label="translate.title_agenda + ' *'"
                label-for="input-title"
                :invalid-feedback="errors.title ? errors.title[0] : ''"
                :state="errors.title ? false : null"
              >
                <b-form-input
                  id="input-2"
                  v-model="form.title"
                  placeholder="Title"
                  required
                ></b-form-input>
              </b-form-group>
              <b-form-group
                :label="translate.desc"
                label-for="input-title"
                :invalid-feedback="
                  errors.description ? errors.description[0] : ''
                "
                :state="errors.description ? false : null"
                v-if="id_form && form.time_out != null "
              >
                <b-form-textarea
                  id="input-title"
                  type="text"
                  name="description"
                  v-model="form.description"
                  :placeholder="translate.desc"
                  rows="3"
                  max-rows="6"
                  trim
                  :state="errors.description ? false : null"
                ></b-form-textarea>
              </b-form-group>

              <!-- HOPES fields — visible for HOPES-eligible positions only -->
              <template v-if="isHopesUser">
              <hr class="my-3" />
              <p class="font-weight-bold text-muted mb-3">HOPES - Hana on AHO</p>

              <b-form-group
                label="PPK (No. Kontrak) *"
                label-for="input-ppk"
                :invalid-feedback="errors.ppk ? errors.ppk[0] : ''"
                :state="errors.ppk ? false : null"
              >
                <b-input-group>
                  <b-form-input
                    id="input-ppk"
                    v-model="form.ppk"
                    placeholder="Masukkan nomor PPK"
                    required
                  ></b-form-input>
                  <b-input-group-append>
                    <b-button
                      variant="outline-primary"
                      @click="lookupPpk"
                      :disabled="!form.ppk || isLookingUp"
                    >
                      <b-spinner small v-if="isLookingUp"></b-spinner>
                      <span v-else>Cek PPK</span>
                    </b-button>
                  </b-input-group-append>
                </b-input-group>
                <small v-if="custInfo" class="text-success mt-1 d-block">
                  Customer: {{ custInfo.cust_nm }} ({{ custInfo.cix_no }})
                </small>
                <small v-if="lookupError" class="text-danger mt-1 d-block">
                  {{ lookupError }}
                </small>
              </b-form-group>

              <b-form-group
                label="No. Customer (CIX No)"
                label-for="input-cix-no"
                :invalid-feedback="errors.cix_no ? errors.cix_no[0] : ''"
                :state="errors.cix_no ? false : null"
              >
                <b-form-input
                  id="input-cix-no"
                  v-model="form.cix_no"
                  placeholder="Auto-fill dari Cek PPK"
                  readonly
                ></b-form-input>
              </b-form-group>

              <b-row>
                <b-col cols="6">
                  <b-form-group
                    label="Status Kunjungan *"
                    label-for="input-main-cd"
                    :invalid-feedback="errors.main_cd ? errors.main_cd[0] : ''"
                    :state="errors.main_cd ? false : null"
                  >
                    <b-form-select
                      id="input-main-cd"
                      v-model="form.main_cd"
                      :options="mainCdOptions"
                      :state="errors.main_cd ? false : null"
                      required
                    ></b-form-select>
                  </b-form-group>
                </b-col>
                <b-col cols="6">
                  <b-form-group
                    label="Sub Status Kunjungan *"
                    label-for="input-sub-cd"
                    :invalid-feedback="errors.sub_cd ? errors.sub_cd[0] : ''"
                    :state="errors.sub_cd ? false : null"
                  >
                    <b-form-select
                      id="input-sub-cd"
                      v-model="form.sub_cd"
                      :options="subCdOptions"
                      :state="errors.sub_cd ? false : null"
                      required
                    ></b-form-select>
                  </b-form-group>
                </b-col>
              </b-row>

              <!-- Promise date — only shown when sub_cd = 100 -->
              <b-form-group
                v-if="form.sub_cd === '100'"
                label="Tanggal Janji Bayar"
                label-for="input-prom-dt"
                :invalid-feedback="errors.prom_dt ? errors.prom_dt[0] : ''"
                :state="errors.prom_dt ? false : null"
              >
                <b-form-input
                  id="input-prom-dt"
                  type="date"
                  v-model="form.prom_dt"
                  :state="errors.prom_dt ? false : null"
                ></b-form-input>
              </b-form-group>

              <!-- HOPES Sync Status (only show on edit if synced) -->
              <div v-if="id_form && hopesStatus" class="mt-2">
                <b-badge :variant="hopesStatusVariant">
                  HOPES: {{ hopesStatus }}
                </b-badge>
                <small v-if="hopesSyncedAt" class="text-muted ml-2">
                  Synced: {{ hopesSyncedAt }}
                </small>
              </div>
              </template>
              <!-- /HOPES fields -->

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
    indexSubAgenda: {
      type: Object,
      default() {
        return {};
      },
    },
    errors: {
      type: Object,
      default: {},
    },
    idAgenda: Number,
  },
  data() {
    return {
      form: {
        title: null,
        description: null,
        time_out: null,
        ppk: null,
        cix_no: null,
        cust_nm: null,
        main_cd: null,
        sub_cd: null,
        prom_dt: null,
      },
      isModalFormBusy: false,
      isLookingUp: false,
      id_form: null,
      okDisable: false,
      modalTitle: "",
      okTitle: this.$page.translations_agenda.save,
      cancelTitle: this.$page.translations_agenda.cancel,
      translate: this.$page.translations_agenda,
      uploadUrl: "#",
      uploadHeaders: {
        "X-Test-Header": "vue-file-agent",
        "X-CSRF-TOKEN": this._token,
      },
      url_add_data_agenda: "agenda.store",
      custInfo: null,
      lookupError: null,
      hopesStatus: null,
      hopesSyncedAt: null,
      mainCdOptions: [
        { value: null, text: "-- Pilih Status --" },
        { value: "10", text: "10 - Ketemu" },
        { value: "11", text: "11 - Tidak Ketemu" },
        { value: "12", text: "12 - Surat" },
      ],
    };
  },
  computed: {
    // Source of truth: config/hopes.php → positions.
    isHopesUser() {
      return this.$page.is_hopes_user === true;
    },
    hopesStatusVariant() {
      if (this.hopesStatus === 'success') return 'success';
      if (this.hopesStatus === 'failed')  return 'danger';
      if (this.hopesStatus === 'pending') return 'warning';
      return 'secondary';
    },
    subCdOptions() {
      const base = [{ value: null, text: "-- Pilih Sub Status --" }];
      if (this.form.main_cd === "10") {
        return base.concat([
          { value: "100", text: "100 - Janji Bayar" },
          { value: "101", text: "101 - Sudah Bayar" },
          { value: "102", text: "102 - Tarik Unit" },
          { value: "103", text: "103 - Pelunasan" },
          { value: "104", text: "104 - Unit Pindah Tangan" },
          { value: "105", text: "105 - Unit Hilang" },
        ]);
      }
      if (this.form.main_cd === "11") {
        return base.concat([
          { value: "106", text: "106 - Tidak Ada di Tempat" },
          { value: "107", text: "107 - Pindah Alamat" },
          { value: "108", text: "108 - Debitur Meninggal" },
        ]);
      }
      if (this.form.main_cd === "12") {
        return base.concat([
          { value: "120", text: "120 - Surat Pemberitahuan" },
          { value: "121", text: "121 - Surat Peringatan 1" },
          { value: "122", text: "122 - Surat Peringatan 2" },
          { value: "123", text: "123 - Surat Penarikan" },
          { value: "124", text: "124 - Surat BASTK" },
          { value: "125", text: "125 - Surat Cek Fisik" },
          { value: "126", text: "126 - Surat Blokir" },
        ]);
      }
      return base;
    },
  },
  watch: {
    "form.main_cd"(newVal, oldVal) {
      if (newVal !== oldVal) {
        this.form.sub_cd = null;
      }
    },
  },
  methods: {
    actionHideModal() {
      this.$emit("handleHidden", true);
      this.resetModalFormAgenda();
    },
    getData() {
      if (Object.keys(this.indexSubAgenda).length != 0) {
        this.modalTitle =
          this.$page.translations_agenda.edit +
          " " +
          this.$page.translations_agenda.agenda;
        const employeesubagenda_item = this.indexSubAgenda;
        this.id_form = employeesubagenda_item.id;

        this.form = Object.assign({}, this.form, {
          title:       employeesubagenda_item.title,
          description: employeesubagenda_item.description,
          time_out:    employeesubagenda_item.time_out,
          ppk:         employeesubagenda_item.ppk,
          cix_no:      employeesubagenda_item.cix_no,
          cust_nm:     employeesubagenda_item.cust_nm || null,
          main_cd:     employeesubagenda_item.main_cd || null,
          sub_cd:      employeesubagenda_item.sub_cd,
          prom_dt:     employeesubagenda_item.prom_dt || null,
        });

        // Show HOPES sync status if available
        this.hopesStatus = employeesubagenda_item.hopes_sync_status || null;
        this.hopesSyncedAt = employeesubagenda_item.hopes_synced_at || null;

        // If cix_no already exists, show customer info
        if (employeesubagenda_item.cix_no) {
          this.custInfo = {
            cix_no: employeesubagenda_item.cix_no,
            cust_nm: employeesubagenda_item.cust_nm || '',
          };
        }
      } else {
        this.modalTitle =
          this.$page.translations_agenda.create +
          " " +
          this.$page.translations_agenda.agenda;
        // Set defaults for new sub-agenda
        this.form = Object.assign({}, this.form, { main_cd: null, sub_cd: null });
      }
    },
    async lookupPpk() {
      if (!this.form.ppk) return;

      this.isLookingUp = true;
      this.lookupError = null;
      this.custInfo = null;

      try {
        const response = await axios.post(
          route("agenda.hopes.select-cust"),
          { ppk: this.form.ppk }
        );

        if (response.data.success) {
          this.custInfo = response.data.data;
          this.form.cix_no  = response.data.data.cix_no;
          this.form.cust_nm = response.data.data.cust_nm;
        } else {
          this.lookupError  = response.data.message || "PPK not found";
          this.form.cix_no  = null;
          this.form.cust_nm = null;
        }
      } catch (error) {
        this.lookupError =
          error.response && error.response.data
            ? error.response.data.message
            : "Failed to connect to HOPES API";
        this.form.cix_no  = null;
        this.form.cust_nm = null;
      } finally {
        this.isLookingUp = false;
      }
    },
    handleOkFormAgenda(bvModalEvt) {
      bvModalEvt.preventDefault();
      this.handleSubmitAgenda();
    },
    resetModalFormAgenda() {
      this.form = {
        title: null,
        description: null,
        time_out: null,
        ppk: null,
        cix_no: null,
        cust_nm: null,
        main_cd: null,
        sub_cd: null,
        prom_dt: null,
      };
      this.id_form = null;
      this.custInfo = null;
      this.lookupError = null;
      this.hopesStatus = null;
      this.hopesSyncedAt = null;
    },
    handleSubmitAgenda() {
      if (this.id_form) {
        this.isModalFormBusy = true;
        this.$inertia
          .put(route("agenda.sub-agenda.update", this.id_form), this.form)
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-employee-agenda");
              });
            }
          });
      } else {
        this.isModalFormBusy = true;
        this.$inertia
          .post(
            route("agenda.sub-agenda.store", this.idAgenda),
            this.form
          )
          .then(() => {
            this.isModalFormBusy = false;
            if (Object.entries(this.errors).length === 0) {
              this.$nextTick(() => {
                this.$bvModal.hide("modal-form-employee-agenda");
              });
            }
          });
      }
    },
  },
};
</script>
