<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ translations_overtime.overtime }} {{ dataOvertime.dovertime.code }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card no-body>
          <b-card-body>
            <b-row class="mb-2">
              <b-col
                col
                lg="12"
                md="12"
                class="mb-4"
                v-if="dataOvertime.approver.status == 'submit'"
              >
                <b-button-group class="float-right flex-wrap">
                  <b-button
                    @click="actionApprove(dataOvertime.approver.id)"
                    variant="info"
                    >{{ translations_overtime.approve }}</b-button
                  >
                  <b-button
                    @click="actionRevisi(dataOvertime.approver.id)"
                    variant="secondary"
                    >{{ translations_overtime.revision }}</b-button
                  >
                  <b-button
                    @click="actionReject(dataOvertime.approver.id)"
                    variant="warning"
                    >{{ translations_overtime.reject }}</b-button
                  >
                </b-button-group>
              </b-col>
              <b-col col lg="4" md="auto">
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
                              v-for="(approver,
                              index) in dataOvertime.approvers"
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
                                >{{ translations_overtime.on_process }}</b-badge
                              >
                              <b-badge
                                v-if="approver.status == 'approve'"
                                variant="success"
                                >{{ translations_overtime.approved }}</b-badge
                              >
                              <b-badge
                                v-if="approver.status == 'reject'"
                                variant="danger"
                                >{{ translations_overtime.rejected }}</b-badge
                              >
                              <b-badge
                                v-if="approver.status == 'revisi'"
                                variant="secondary"
                                >{{ translations_overtime.revised }}</b-badge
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
              <b-col lg="8" md="auto">
                <b-card-group deck>
                  <b-card
                    border-variant="primary"
                    :header="
                      dataOvertime.dovertime.code +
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
                                v-if="dataOvertime.status == 'submit'"
                                variant="info"
                                >{{ translations_overtime.on_process }}</b-badge
                              >
                              <b-badge
                                v-if="dataOvertime.status == 'approve'"
                                variant="success"
                                >{{ translations_overtime.approved }}</b-badge
                              >
                              <b-badge
                                v-if="dataOvertime.status == 'reject'"
                                variant="danger"
                                >{{ translations_overtime.rejected }}</b-badge
                              >
                              <b-badge
                                v-if="dataOvertime.status == 'revisi'"
                                variant="secondary"
                                >{{ translations_overtime.revised }}</b-badge
                              >
                            </td>
                          </tr>
                          <tr>
                            <th class="fit">{{ translations_overtime.type }}</th>
                            <td>
                              <b-badge
                                >{{ dataOvertime.overtime_type.name }}
                              </b-badge>
                            </td>
                          </tr>
                          <tr>
                            <th>{{ translations_overtime.department }}</th>
                            <td>
                              {{
                                proposeEmployee.emp_history.position.department
                                  .department_name
                              }}
                            </td>
                          </tr>
                          <tr>
                            <th>{{ translations_overtime.branch }}</th>
                            <td>
                              {{
                                proposeEmployee.emp_history.branch.branch_name
                              }}
                            </td>
                          </tr>
                          <tr>
                            <th class="fit">{{ translations_overtime.purpose }}</th>
                            <td>{{ dataOvertime.dovertime.purpose }}</td>
                          </tr>
                          <tr>
                            <th class="fit">{{ translations_overtime.date }}</th>
                            <td>
                              <b-badge
                                class="mr-1"
                                v-if="
                                  dataOvertime.dovertime.date_range.length > 0
                                "
                                v-for="(date_range, index) in dataOvertime
                                  .dovertime.date_range"
                                :key="index"
                                variant="primary"
                              >
                                {{ date_range }}
                              </b-badge>
                            </td>
                          </tr>
                          <tr>
                            <th class="fit">{{ translations_overtime.member }}</th>
                            <td>
                              <b-badge
                                class="mr-1"
                                v-if="dataOvertime.dovertime.members.length > 0"
                                v-for="(member, index) in dataOvertime.dovertime
                                  .members"
                                :key="index"
                                variant="primary"
                              >
                                {{ member.fullname }}
                              </b-badge>
                            </td>
                          </tr>
                          <tr>
                            <th class="fit">{{ translations_overtime.detail }}</th>
                            <td>{{ dataOvertime.dovertime.detail }}</td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </b-card>
                </b-card-group>
              </b-col>
            </b-row>
            <b-row v-if="dataOvertime.attachment.length > 0" class="mb-2 mt-4">
              <b-col>
                <h5>{{ translations_overtime.attachment }}</h5>
                <div class="table-responsive">
                  <table class="table table-bordered">
                    <thead class="thead-dark">
                      <tr>
                        <th>file</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr
                        v-for="(attachment, index) in dataOvertime.attachment"
                        :key="index"
                      >
                        <td>
                          <a
                            :href="
                              route('download.submission-attachment', {
                                name: attachment.name,
                                dSubmissionAttachment: attachment.id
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
          </b-card-body>
        </b-card>
      </div>
    </div>
    <modal-form-approval
      :title="modalTitle"
      :caption="modalCaption"
      :variant="buttonClicked"
      :idItemClicked="idItemClicked"
      @handleOk="handleOk"
      @handleHidden="handleHidden"
    />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import { Timeline, TimelineItem, TimelineTitle } from "vue-cute-timeline";
import ModalFormApproval from "@/components/ModalFormApproval";

export default {
  metaInfo: { title: "Preview Approval Overtime" },
  props: [
    "breadcrumbItems",
    "dataOvertime",
    "translations_overtime",
    "proposeEmployee",
    "userinfo",
    "__approving"
  ],
  metaInfo: { title: "Preview Approval Overtime" },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    Timeline,
    TimelineItem,
    TimelineTitle,
    ModalFormApproval
  },
  data() {
    return {
      buttonClicked: "",
      idItemClicked: null,
      modalCaption: "",
      modalTitle: "",
      timelinecolor: {
        success: "#1cc88a",
        info: "#36b9cc",
        danger: "#e74a3b",
        warning: "#f6c23e"
      }
    };
  },
  methods: {
    actionApprove(id) {
      this.buttonClicked = "approve";
      this.idItemClicked = id;
      this.modalTitle = this.translations_overtime.approval_form;
      this.modalCaption = this.translations_overtime.approve_caption;

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    actionRevisi(id) {
      this.buttonClicked = "revisi";
      this.idItemClicked = id;
      this.modalTitle = this.translations_overtime.revision_form;
      this.modalCaption = this.translations_overtime.revision_caption;

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    actionReject(id) {
      this.buttonClicked = "reject";
      this.idItemClicked = id;
      this.modalTitle = this.translations_overtime.reject_form;
      this.modalCaption = this.translations_overtime.reject_caption;

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    handleHidden() {
      this.buttonClicked = "";
      this.idItemClicked = null;
      this.modalTitle = "";
      this.modalCaption = "";
    },
    handleOk(item) {
      this.$inertia.put(route(this.__approving, item.id), item).then(() => {
        this.buttonClicked = "";
        this.idItemClicked = null;
        this.modalTitle = "";
        this.modalCaption = "";
      });
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    }
  }
};
</script>
