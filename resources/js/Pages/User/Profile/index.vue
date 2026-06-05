<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ userinfo.employee.fullname }}'s Profile
      </h1>
    </div>
    <!-- <b-row v-if="$moment().isBefore(userinfo.config.limit_edit)">
      <b-container fluid>
        <b-col>
          <b-alert show variant="dark">
            <p class="mb-0">
              You can change your profile data until
              <strong
                >{{
                  userinfo.config.limit_edit | moment("DD/MM/YYYY")
                }},</strong
              >
              make sure that you have entered correctly.
            </p>
          </b-alert>
        </b-col>
      </b-container>
    </b-row> -->

    <b-row class="mt-3" style="word-break: break-word">
      <b-col xl="4" class="order-xl-2">
        <b-card no-body class="card-profile" alt="Image placeholder" img-top>
          <b-row class="justify-content-center">
            <b-col>
              <upload-image
                :_token="_token"
                :url="url_upload_profile"
                :photourl="userinfo.config ? userinfo.config.photo_url : null"
                :can-action="true"
              />
            </b-col>
          </b-row>

          <b-card-body class="pt-0 mt-3">
            <div>
              <inertia-link
                v-if="can.edit_employee"
                :href="route(__edit)"
                class="text-secondary float-right"
                v-b-tooltip.hover.bottom="translations_emp.emp_edit"
                ><i class="fa fa-edit" aria-hidden="true"></i
              ></inertia-link>
              <h4>{{ translations_emp.personal_info }}</h4>
              <hr />
              <table class="table table-borderless">
                <tbody>
                  <tr>
                    <th class="fit">{{ translations_emp.name }}</th>
                    <td>
                      {{ userinfo.employee.fullname }}
                    </td>
                  </tr>
                  <!-- <tr>
                    <th class="fit">Title</th>
                    <td>
                      {{
                        userinfo.employee.title &&
                        userinfo.employee.title.title_name
                      }}
                    </td>
                  </tr> -->
                  <tr>
                    <th class="fit">{{ translations_emp.gender }}</th>
                    <td>
                      {{ userinfo.employee.gender === "L" ? "Male" : "Female" }}
                    </td>
                  </tr>
                  <tr>
                    <th class="fit">NIK</th>
                    <td>{{ userinfo.employee.nik }}</td>
                  </tr>
                  <tr>
                    <th class="fit">{{ translations_emp.birth_date }}</th>
                    <td v-if="employee.detail">
                      {{ employee.detail.date_of_birth | moment("DD/MM/YYYY") }}
                    </td>
                  </tr>
                  <tr v-if="employee.detail">
                    <th class="fit">KTP</th>
                    <td>{{ employee.detail.no_ktp }}</td>
                  </tr>
                  <tr v-if="employee.detail">
                    <th class="fit">NPWP</th>
                    <td>{{ employee.detail.no_npwp }}</td>
                  </tr>
                  <tr v-if="employee.detail">
                    <th class="fit">BPJS</th>
                    <td>{{ employee.detail.no_bpjs }}</td>
                  </tr>
                  <tr v-if="employee.detail">
                    <th class="fit">REKENING</th>
                    <td>{{ employee.detail.no_rek }}</td>
                  </tr>
                  <tr v-if="employee.detail">
                    <th class="fit">PTKP</th>
                    <td>{{ employee.detail.ptkp_status }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </b-card-body>
        </b-card>
      </b-col>

      <b-col xl="8" class="order-xl-1">
        <b-card>
          <h4>{{ translations_emp.contact_info }}</h4>
          <hr />
          <table class="table table-borderless">
            <tbody>
              <tr>
                <th class="fit">Email</th>
                <td>{{ userinfo.employee.email }}</td>
              </tr>
              <tr>
                <th class="fit">Email 2</th>
                <td>{{ userinfo.employee.email2 }}</td>
              </tr>
              <tr>
                <th class="fit">{{ translations_emp.phone }}</th>
                <td>{{ userinfo.employee.mobile }}</td>
              </tr>
              <tr>
                <th class="fit">{{ translations_emp.telephone }}</th>
                <td>{{ userinfo.employee.phone }}</td>
              </tr>
              <tr>
                <th class="fit">{{ translations_emp.telephone }} 2</th>
                <td>{{ userinfo.employee.phone_two }}</td>
              </tr>
              <tr>
                <th class="fit">{{ translations_emp.address }}</th>
                <td>{{ userinfo.employee.address }}</td>
              </tr>
              <tr>
                <th class="fit">{{ translations_emp.address }} 2</th>
                <td>{{ userinfo.employee.address_two }}</td>
              </tr>
            </tbody>
          </table>

          <h4 class="mt-5">{{ translations_emp.emp_info }}</h4>
          <hr />
          <table class="table table-borderless">
            <tbody>
              <tr>
                <th class="fit">{{ translations_emp.hired_date }}</th>
                <td>
                  {{ userinfo.employee.hired_at | moment("DD/MM/YYYY") }}
                </td>
              </tr>
              <tr>
                <th class="fit">{{ translations_emp.early_placement }}</th>
                <td>
                  {{ employee.branch.branch_name }}
                </td>
              </tr>
              <tr>
                <th class="fit">{{ translations_emp.permanent_date }}</th>
                <td v-if="employee.detail">
                  {{ employee.detail.permanent_at | moment("DD/MM/YYYY") }}
                </td>
              </tr>
              <tr v-if="userinfo.employee.terminated_at" class="text-danger">
                <th class="fit">{{ translations_emp.terminate_date }}</th>
                <td>
                  {{ userinfo.employee.terminated_at | moment("DD/MM/YYYY") }}
                </td>
              </tr>
            </tbody>
          </table>
        </b-card>
      </b-col>
    </b-row>

    <b-card class="mt-3">
      <b-row>
        <b-col>
          <b-button
            v-if="employee_detail.length > 0 && can.create_history"
            size="sm"
            class="float-right"
            v-b-modal.modal-prevent-closing
            v-b-tooltip.hover
            :title="translations_emp.add + ' ' + translations_emp.history"
            variant="primary"
            @click="itemClicked = null"
            ><i class="fa fa-plus"></i
          ></b-button>
          <h4>{{ translations_emp.history }}</h4>
          <hr />
          <b-row v-if="employee_detail.length > 0">
            <b-col>
              <table class="table mt-4">
                <thead class="thead-dark">
                  <tr>
                    <th scope="col">{{ translations_emp.position }}</th>
                    <th scope="col"></th>
                    <th scope="col">{{ translations_emp.period }}</th>
                    <th scope="col" v-if="can.action_history">
                      {{ translations_emp.action }}
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, index) in employee_detail" :key="item.id">
                    <td>
                      <em>{{ item.position.position_name }}</em> in
                      {{ item.branch.branch_name }}
                    </td>
                    <td></td>
                    <td>
                      <em>
                        <span>
                          {{
                            item.year_started | moment("DD MMMM YYYY")
                          }} </span
                        >-
                        <span v-if="item.year_started && item.year_finished">{{
                          item.year_finished | moment("DD MMMM YYYY")
                        }}</span>
                        <span v-else>{{ translations_emp.now }}</span>
                      </em>
                    </td>
                    <td v-if="can.action_history">
                      <b-button-group size="sm">
                        <b-button
                          v-if="item.can.update"
                          v-b-modal.modal-prevent-closing
                          v-b-tooltip.hover
                          :title="translations_emp.edit_history"
                          variant="primary"
                          @click="itemClicked = index"
                          ><i class="fa fa-edit" aria-hidden="true"></i
                        ></b-button>
                        <b-button
                          v-if="item.can.delete"
                          href="#"
                          variant="danger"
                          v-b-tooltip.hover
                          :title="translations_emp.delete_history"
                          @click="showMsgBoxDeleteHistory(item.id)"
                          ><i class="fa fa-trash-alt" aria-hidden="true"></i
                        ></b-button>
                      </b-button-group>
                    </td>
                  </tr>
                </tbody>
              </table>
            </b-col>
          </b-row>
          <b-row v-else align-h="center">
            <b-button
              v-if="can.create_history"
              v-b-modal.modal-prevent-closing
              variant="primary"
              @click="itemClicked = null"
              >{{
                translations_emp.add + " " + translations_emp.history
              }}</b-button
            >
          </b-row>
        </b-col>
      </b-row>
    </b-card>

    <b-card class="mt-3">
      <b-row>
        <b-col>
          <EmployeeContract
            :id_employee="employee.id"
            :can-create="can.create_contract"
            :can-action="can.action_contract"
            :isAdmin="false"
          />
        </b-col>
      </b-row>
    </b-card>

    <b-card class="mt-3">
      <h4>Supervisor</h4>
      <PositionLevel :isAdmin="false" :id_employee="userinfo.employee.id" />
    </b-card>
    <b-card no-body class="mt-3">
      <b-tabs v-model="tabIndexEmployee" @activate-tab="activeTab" card>
        <b-tab :title="translations_emp.emergency_contact">
          <EmergencyContact
            :id_employee="userinfo.employee.id"
            :can-create="can.create_emergency"
            :can-action="can.action_emergency"
            :isAdmin="false"
          />
        </b-tab>
        <b-tab :title="translations_emp.education">
          <EmployeeEducation
            :id_employee="userinfo.employee.id"
            :can-create="can.create_education"
            :can-action="can.action_education"
            :isAdmin="false"
          />
        </b-tab>
        <b-tab :title="translations_emp.work_exp">
          <WorkExperience
            :id_employee="userinfo.employee.id"
            :can-create="can.create_experience"
            :can-action="can.action_experience"
            :isAdmin="false"
          />
        </b-tab>
        <b-tab :title="translations_emp.achievement">
          <EmployeeAchievement
            :id_employee="userinfo.employee.id"
            :can-create="can.create_achievement"
            :can-action="can.action_achievement"
            :isAdmin="false"
          />
        </b-tab>
        <b-tab :title="translations_emp.family">
          <EmployeeDepedent
            :id_employee="userinfo.employee.id"
            :can-create="can.create_depedent"
            :can-action="can.action_depedent"
            :isAdmin="false"
          />
        </b-tab>
        <b-tab :title="translations_emp.attachment">
          <EmployeeAttachment
            :id_employee="userinfo.employee.id"
            :can-action="can.action_attachment"
            :isAdmin="false"
          />
        </b-tab>
        <b-tab :title="translations_emp.training">
          <EmployeeTraining
            :id_employee="userinfo.employee.id"
            :can-create="can.create_training"
            :can-action="can.action_training"
            :isAdmin="false"
          />
        </b-tab>
      </b-tabs>
    </b-card>

    <b-card class="mt-3 mb-2">
      <b-row>
        <b-col>
          <ActivityLog :dataActivities="dataActivities" typeLog="employee" />
        </b-col>
      </b-row>
    </b-card>

    <modal-form-emp-history
      :dataBranch="dataBranch"
      :dataPosition="dataPosition"
      :errors="errors"
      :indexEmpHistory="itemClicked"
    />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormEmpHistory from "@/components/ModalFormEmpHistory";
import EmergencyContact from "@/components/EmployeeEmergencyContact";
import EmployeeEducation from "@/components/EmployeeEducation";
import WorkExperience from "@/components/EmployeeWorkExperience";
import EmployeeAchievement from "@/components/EmployeeAchievement";
import EmployeeDepedent from "@/components/EmployeeDepedent";
import EmployeeAttachment from "@/components/EmployeeAttachment";
import EmployeeTraining from "@/components/EmployeeTraining";
import UploadImage from "@/components/UploadImage";
import EmployeeLevel from "@/components/EmployeeLevel";
import PositionLevel from "@/components/PositionLevel";
import EmployeeContract from "@/components/EmployeeContract";
import ActivityLog from "@/components/ActivityLog";

export default {
  props: [
    "employee_detail",
    "employee",
    "can",
    "dataActivities",
    "dataBranch",
    "dataPosition",
    "errors",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "perPage",
    "translations_emp",
    "__edit",
    "__destroy_history",
    "_token"
  ],
  metaInfo: { title: "User Employee" },
  data() {
    return {
      itemClicked: null,
      tabIndexEmployee: 0,
      url_upload_profile: "profile.photo-profile.upload"
    };
  },
  beforeMount() {
    this.setLsTabEmployee();
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormEmpHistory,
    EmergencyContact,
    EmployeeEducation,
    WorkExperience,
    EmployeeAchievement,
    EmployeeDepedent,
    EmployeeAttachment,
    EmployeeTraining,
    UploadImage,
    EmployeeLevel,
    EmployeeContract,
    ActivityLog,
    PositionLevel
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
    submitDelete(id) {
      this.$inertia.delete(
        route(this.__destroy_history, [this.userinfo.id_employee, id])
      );
    }
  }
};
</script>
<style scoped>
.table td.fit,
.table th.fit {
  white-space: nowrap;
  width: 1%;
}
</style>
