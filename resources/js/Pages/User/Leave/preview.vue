<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_leave.leave }} {{ dataLeave.dleave.code }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card no-body>
          <b-card-body>
            <b-row class="mb-2">
              <b-col col lg="4" md="auto" v-if="!isEmpBOD">
                <b-card-group deck>
                  <b-card
                    border-variant="info"
                    header="Approver"
                    header-bg-variant="info"
                    header-text-variant="white"
                    align="left"
                  >
                    <div class="table-responsive">
                      <table class="table table-borderless">
                        <tbody>
                          <ul class="list-unstyled">
                            <b-media
                              tag="li"
                              class="my-4"
                              v-for="(approver, index) in dataLeave.approvers"
                              :key="index"
                            >
                              <template #aside>
                                <b-img
                                  :src="
                                    approver.employee.user.config == null ||
                                    approver.employee.user.config.photo_url ==
                                      null
                                      ? '/images/approver.png'
                                      : approver.employee.user.config.photo_url
                                  "
                                  width="64"
                                  alt="placeholder"
                                  rounded="circle"
                                ></b-img>
                              </template>
                              <h5 class="mt-0 mb-1">
                                {{
                                  approver.employee.fullname +
                                  " ( " +
                                  approver.employee.emp_history.position
                                    .position_name +
                                  " ) "
                                }}
                              </h5>
                              <b-badge
                                v-if="approver.status == 'submit'"
                                variant="info"
                                >{{ translations_leave.on_process }}</b-badge
                              >
                              <b-badge
                                v-if="approver.status == 'approve'"
                                variant="success"
                                >{{ translations_leave.approved }}</b-badge
                              >
                              <b-badge
                                v-if="approver.status == 'reject'"
                                variant="danger"
                                >{{ translations_leave.rejected }}</b-badge
                              >
                              <b-badge
                                v-if="approver.status == 'revisi'"
                                variant="secondary"
                                >{{ translations_leave.revised }}</b-badge
                              >

                              <p class="mt-1 mb-0" v-if="approver.msg">
                                {{ approver.msg }}
                              </p>
                              <span v-else>-</span>
                            </b-media>
                          </ul>
                        </tbody>
                      </table>
                    </div>
                  </b-card>
                </b-card-group>
              </b-col>
              <b-col :lg="!isEmpBOD ? '8' : '12'" md="auto">
                <b-card-group deck>
                  <b-card
                    border-variant="primary"
                    :header="
                      dataLeave.dleave.code +
                      ' - ' +
                      proposeEmployee.fullname +
                      ' ( ' +
                      proposeEmployee.emp_history.position.position_name +
                      ' ) '
                    "
                    header-bg-variant="primary"
                    header-text-variant="white"
                    align="left"
                  >
                    <div class="table-responsive">
                      <table class="table table-borderless">
                        <tbody>
                          <tr>
                            <th>Status</th>
                            <td>
                              <b-badge
                                v-if="dataLeave.status == 'submit'"
                                variant="info"
                                >{{ translations_leave.on_process }}</b-badge
                              >
                              <b-badge
                                v-if="dataLeave.status == 'approve'"
                                variant="success"
                                >{{ translations_leave.approved }}</b-badge
                              >
                              <b-badge
                                v-if="dataLeave.status == 'reject'"
                                variant="danger"
                                >{{ translations_leave.rejected }}</b-badge
                              >
                              <b-badge
                                v-if="dataLeave.status == 'revisi'"
                                variant="secondary"
                                >{{ translations_leave.revised }}</b-badge
                              >
                            </td>
                          </tr>
                          <tr>
                            <th class="fit">
                              {{ translations_leave.leave_type }}
                            </th>
                            <td v-if="dataLeave.dleave.status_bl == true">
                              {{ translations_leave.block_leave }}
                            </td>
                            <td v-else>
                              {{ dataLeave.dleave.ref_leave_type.name }}
                            </td>
                          </tr>
                          <tr>
                            <th>{{ translations_leave.department }}</th>
                            <td>
                              {{
                                proposeEmployee.emp_history.position.department
                                  .department_name
                              }}
                            </td>
                          </tr>
                          <tr>
                            <th>{{ translations_leave.branch }}</th>
                            <td>
                              {{
                                proposeEmployee.emp_history.branch.branch_name
                              }}
                            </td>
                          </tr>
                          <tr v-if="!isEmpBOD">
                            <th class="fit">{{ translations_leave.handover }}</th>
                            <td>
                              {{
                                dataLeave.dleave.handover_emp
                                  ? dataLeave.dleave.handover_emp.fullname
                                  : "-"
                              }}
                              <i
                                v-if="dataLeave.dleave.approve_handover"
                                class="fa fa-check-circle"
                                style="color: teal"
                                aria-hidden="true"
                              ></i>
                            </td>
                          </tr>
                          <tr>
                            <th class="fit">{{ translations_leave.date }}</th>
                            <td>
                              {{
                                dataLeave.dleave.from
                                  | moment("dddd, MMMM Do YYYY")
                              }}
                              -
                              {{
                                dataLeave.dleave.until
                                  | moment("dddd, MMMM Do YYYY")
                              }}
                            </td>
                          </tr>
                          <tr>
                            <th class="fit">{{ translations_leave.reason }}</th>
                            <td>{{ dataLeave.dleave.reason }}</td>
                          </tr>
                          <tr>
                            <th class="fit">
                              {{ translations_leave.used_leave }}
                            </th>
                            <td>{{ dataLeave.dleave.use }}</td>
                          </tr>
                          <tr>
                            <th class="fit">{{ translations_leave.others }}</th>
                            <td>{{ dataLeave.dleave.others }}</td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </b-card>
                </b-card-group>
              </b-col>
            </b-row>
            <b-row v-if="dataLeave.attachment.length > 0" class="mb-2 mt-4">
              <b-col>
                <h5>{{ translations_leave.attachment }}</h5>
                <div class="table-responsive">
                  <table class="table table-bordered">
                    <thead class="thead-dark">
                      <tr>
                        <th>file</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(attachment, index) in dataLeave.attachment"
                        :key="index"
                      >
                        <td>
                          <a
                            :href="
                              route('download.submission-attachment', {
                                name: attachment.name,
                                dSubmissionAttachment: attachment.id,
                              })
                            "
                            target="_blank"
                            rel="noopener noreferrer"
                          >
                            {{ attachment.real_name }}
                          </a>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </b-col>
            </b-row>
            <b-row v-if="dataActivities.length > 0">
              <b-col>
                <ActivityLog :dataActivities="dataActivities" typeLog="leave" />
              </b-col>
            </b-row>
          </b-card-body>
        </b-card>
      </div>
    </div>
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ActivityLog from "@/components/ActivityLog";

import { Timeline, TimelineItem, TimelineTitle } from "vue-cute-timeline";

export default {
  metaInfo: { title: "Preview Leave" },
  props: [
    "userinfo",
    "breadcrumbItems",
    "dataActivities",
    "dataLeave",
    "proposeEmployee",
    "translations_leave",
  ],
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Timeline,
    TimelineItem,
    TimelineTitle,
    ActivityLog,
  },
  data() {
    return {
      isEmpBOD: false,
      timelinecolor: {
        success: "#1cc88a",
        info: "#36b9cc",
        danger: "#e74a3b",
        warning: "#f6c23e",
      },
    };
  },
  mounted() {
    this.isEmpBOD =
      (this.userinfo.roles != "admin" &&
        this.proposeEmployee.emp_history.position.department.alias == "BOD") ||
      (this.userinfo.roles == "admin" &&
        this.proposeEmployee.emp_history.position.department.alias == "BOD");

    moment.locale(this.userinfo.config.locale);
  },
  methods: {},
};
</script>
