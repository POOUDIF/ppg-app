<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_permit.permit }} {{ dataPermit.dpermit.code }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card no-body>
          <b-card-body>
            <b-row class="mb-2">
              <b-col
                col
                lg="4"
                md="auto"
                v-if="
                  userinfo.roles == 'user'
                    ? userinfo.employee.position_now.position.department
                        .alias != 'BOD'
                    : true
                "
              >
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
                              v-for="(approver, index) in dataPermit.approvers"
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
                                >{{ translations_permit.on_process_approve }}</b-badge
                              >
                              <b-badge
                                v-if="approver.status == 'approve'"
                                variant="success"
                                >{{ translations_permit.approved }}</b-badge
                              >
                              <b-badge
                                v-if="approver.status == 'reject'"
                                variant="danger"
                                >{{ translations_permit.rejected }}</b-badge
                              >
                              <b-badge
                                v-if="approver.status == 'revisi'"
                                variant="secondary"
                                >{{ translations_permit.revised }}</b-badge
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
                <b-card-group deck>
                  <b-card
                    border-variant="info"
                    header="HR Admin"
                    header-bg-variant="info"
                    header-text-variant="white"
                    align="left"
                    class="mt-2"
                  >
                    <div class="table-responsive">
                      <table class="table table-borderless">
                        <tbody>
                          <ul class="list-unstyled">
                            <b-media tag="li" class="my-4">
                              <template #aside>
                                <b-img
                                  src="/images/approver.png"
                                  width="64"
                                  alt="placeholder"
                                  rounded="circle"
                                ></b-img>
                              </template>
                              <h5 class="mt-0 mb-1">HR Admin</h5>
                              <b-badge
                                v-if="dataPermit.dpermit.hrd_status == 'submit'"
                                variant="info"
                                >{{
                                  translations_permit.on_process_validate
                                }}</b-badge
                              >
                              <b-badge
                                v-if="
                                  dataPermit.dpermit.hrd_status == 'approve'
                                "
                                variant="success"
                                >{{ translations_permit.validated }}</b-badge
                              >
                              <b-badge
                                v-if="dataPermit.dpermit.hrd_status == 'revisi'"
                                variant="secondary"
                                >{{ translations_permit.revised }}</b-badge
                              >
                              <p
                                class="mt-1 mb-0"
                                v-if="dataPermit.dpermit.message"
                              >
                                {{ dataPermit.dpermit.message }}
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
              <b-col
                :lg="
                  userinfo.roles == 'user'
                    ? userinfo.employee.position_now.position.department
                        .alias != 'BOD'
                      ? '8'
                      : '12'
                    : '8'
                "
                md="auto"
              >
                <b-card-group deck>
                  <b-card
                    border-variant="primary"
                    :header="
                      dataPermit.dpermit.code +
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
                                v-if="dataPermit.status == 'submit'"
                                variant="info"
                                >{{
                                  translations_permit.on_process_approve
                                }}</b-badge
                              >
                              <b-badge
                                v-if="dataPermit.status == 'approve'"
                                variant="success"
                                >{{ translations_permit.approved }}</b-badge
                              >
                              <b-badge
                                v-if="dataPermit.status == 'reject'"
                                variant="danger"
                                >{{ translations_permit.rejected }}</b-badge
                              >
                              <b-badge
                                v-if="dataPermit.status == 'revisi'"
                                variant="secondary"
                                >{{ translations_permit.revised }}d</b-badge
                              >
                            </td>
                          </tr>
                          <tr>
                            <th>{{ translations_permit.department }}</th>
                            <td>
                              {{
                                proposeEmployee.emp_history.position.department
                                  .department_name
                              }}
                            </td>
                          </tr>
                          <tr>
                            <th>{{ translations_permit.branch }}</th>
                            <td>
                              {{
                                proposeEmployee.emp_history.branch.branch_name
                              }}
                            </td>
                          </tr>
                          <tr>
                            <th>{{ translations_permit.permit_type }}</th>
                            <td>{{ dataPermit.permit_type.name }}</td>
                          </tr>
                          <tr>
                            <th class="fit">{{ translations_permit.date }}</th>
                            <td v-if="dataPermit.dpermit.until != null">
                              {{
                                dataPermit.dpermit.from
                                  | moment("dddd, MMMM Do YYYY")
                              }}
                              -
                              {{
                                dataPermit.dpermit.until
                                  | moment("dddd, MMMM Do YYYY")
                              }}
                            </td>
                            <td v-else>
                              {{
                                dataPermit.dpermit.from
                                  | moment("dddd, MMMM Do YYYY")
                              }}
                            </td>
                          </tr>
                          <tr>
                            <th class="fit">
                              {{ translations_permit.time_in }}
                            </th>
                            <td>{{ dataPermit.dpermit.time_in || "-" }}</td>
                          </tr>
                          <tr>
                            <th class="fit">
                              {{ translations_permit.time_out }}
                            </th>
                            <td>{{ dataPermit.dpermit.time_out || "-" }}</td>
                          </tr>
                          <tr>
                            <th class="fit">
                              {{ translations_permit.reason }}
                            </th>
                            <td>{{ dataPermit.dpermit.reason }}</td>
                          </tr>
                          <tr v-if="dataPermit.dpermit.is_cut_leave">
                            <th class="fit">
                              {{ translations_permit.cut_leave }}
                            </th>
                            <td>{{ dataPermit.dpermit.use_cut_leave }}</td>
                          </tr>
                          <tr v-if="dataPermit.dpermit.is_cut_leave">
                            <th class="fit">
                              {{ translations_permit.unpaid_leave }}
                            </th>
                            <td>{{ dataPermit.dpermit.use_unpaid_leave }}</td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </b-card>
                </b-card-group>
              </b-col>
            </b-row>
            <b-row v-if="dataPermit.attachment.length > 0" class="mb-2 mt-4">
              <b-col>
                <h5>{{ translations_permit.attachment }}</h5>
                <div class="table-responsive">
                  <table class="table table-bordered">
                    <thead class="thead-dark">
                      <tr>
                        <th>file</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(attachment, index) in dataPermit.attachment"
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
                <ActivityLog
                  :dataActivities="dataActivities"
                  typeLog="permit"
                />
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
  metaInfo: { title: "Preview Permit" },
  props: [
    "userinfo",
    "breadcrumbItems",
    "dataPermit",
    "dataActivities",
    "proposeEmployee",
    "translations_permit",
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
  mounted() {
    moment.locale(this.userinfo.config.locale);
  },
  data() {
    return {
      timelinecolor: {
        success: "#1cc88a",
        info: "#36b9cc",
        danger: "#e74a3b",
        warning: "#f6c23e",
      },
    };
  },
  methods: {},
};
</script>
