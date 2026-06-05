<template>
  <div>
    <b-modal
      id="modal-detail-warning-letter"
      :title="'Warning Letter - ' + activeWarningLetter.doc_no"
      hide-footer
      centered
      size="lg"
      @show="getData"
      @hidden="resetModal"
    >
      <b-row class="mb-4">
        <b-col cols="12" md="8">
          <table class="table table-borderless">
            <tbody>
              <tr>
                <th class="fit">Kategori Surat</th>
                <td>
                  {{
                    activeWarningLetter.warning_letter_category
                      ? activeWarningLetter.warning_letter_category.name
                      : ""
                  }}
                </td>
              </tr>
              <tr>
                <th class="fit">Jangka Waktu</th>
                <td>
                  {{
                    activeWarningLetter.warning_letter_category
                      ? activeWarningLetter.warning_letter_category.active_month
                      : ""
                  }}
                  Bulan
                </td>
              </tr>
              <tr>
                <th class="fit">Aktif Dari</th>
                <td>
                  {{ activeWarningLetter.active_from | moment("DD/MM/YYYY") }}
                </td>
              </tr>
              <tr>
                <th class="fit">Aktif Sampai</th>
                <td>
                  {{ activeWarningLetter.active_until | moment("DD/MM/YYYY") }}
                </td>
              </tr>
            </tbody>
          </table>
        </b-col>
      </b-row>

      <b-row class="mb-4">
        <b-col>
          <p>Telah melakukan pelanggaran sebagai berikut :</p>
          <b-list-group>
            <b-list-group-item
              v-for="(
                warningMessage, index
              ) in activeWarningLetter.warning_list"
              :key="index"
            >
              {{ warningMessage }}
            </b-list-group-item>
          </b-list-group>
        </b-col>
      </b-row>

      <b-row
        v-if="
          activeWarningLetter.warning_letter_details &&
          activeWarningLetter.warning_letter_details.length > 0
        "
        class="mb-4"
      >
        <b-col>
          <h5>Detail Pelanggaran:</h5>
          <b-table
            striped
            hover
            :items="activeWarningLetter.warning_letter_details"
            :fields="fieldWarningLetterLabel"
            :sort-by.sync="sortByWlDetail"
            :sort-desc.sync="sortDescWlDetail"
          >
            <!-- A custom formatted column -->
            <template #cell(attendance_date)="data">
              {{ data.value | moment("DD/MM/YYYY") }}
            </template>
          </b-table>
        </b-col>
      </b-row>
      <b-row class="mb-4">
        <b-col>
          <a
            class="btn btn-secondary d-block"
            :href="route(__previewEmailPunishment, activeWarningLetter.id)"
            target="_blank"
          >
            Lihat Surat
          </a>
        </b-col>
      </b-row>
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
    __previewEmailPunishment: {
      required: true,
    },
  },
  data() {
    return {
      activeWarningLetter: {},
      sortByWlDetail: "attendance_date",
      sortDescWlDetail: false,
      fieldWarningLetterLabel: [
        {
          key: "attendance_date",
          label: "Tanggal",
          sortable: true,
        },
        {
          key: "violation_message",
          label: "Keterangen",
          sortable: true,
        },
      ],
    };
  },
  methods: {
    getData() {
      this.activeWarningLetter =
        this.$page.warningLetter.data[this.indexWarningLetter];
    },
    handleOK(bvModalEvt) {
      // Prevent modal from closing
      bvModalEvt.preventDefault();
      // Trigger submit handler
      this.handleSubmit();
    },
    resetModal() {
      this.activeWarningLetter = {};
    },
  },
};
</script>
