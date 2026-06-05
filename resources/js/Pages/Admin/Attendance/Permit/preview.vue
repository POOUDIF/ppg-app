<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">Permit {{ dataPermit.code }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card no-body>
          <b-card-body>
            <b-row class="mb-2">
              <b-col col lg="12" md="12" class="mb-4" v-if="dataPermit.dpermit.hrd_status == 'submit'">
                <b-button-group class="float-right">
                  <b-button @click="actionApprove(dataPermit.dpermit.id)" variant="info">Approve</b-button>
                  <b-button @click="actionRevisi(dataPermit.dpermit.id)" variant="secondary">Revision</b-button>
                </b-button-group>
              </b-col>
              <b-col col lg="4" md="auto">
                <b-card-group deck>
                  <b-card border-variant="info" header="Approver" header-bg-variant="info" header-text-variant="white"
                    align="left">
                    <table class="table table-borderless">
                      <tbody>
                        <ul class="list-unstyled">
                          <b-media tag="li" class="my-4" v-for="(approver, index) in dataPermit.approvers" :key="index">
                            <template #aside>
                              <b-img :src="
                                approver.employee.user.config == null ||
                                  approver.employee.user.config.photo_url ==
                                  null
                                  ? '/images/approver.png'
                                  : approver.employee.user.config.photo_url
                              " width="64" alt="placeholder" rounded="circle"></b-img>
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
                            <b-badge v-if="approver.status == 'submit'" variant="info">On process approving</b-badge>
                            <b-badge v-if="approver.status == 'approve'" variant="success">Permit Approved</b-badge>
                            <b-badge v-if="approver.status == 'reject'" variant="danger">Permit Rejected</b-badge>
                            <b-badge v-if="approver.status == 'revisi'" variant="secondary">Permit Revised</b-badge>

                            <p class="mt-1 mb-0" v-if="approver.msg">
                              {{ approver.msg }}
                            </p>
                            <span v-else>-</span>
                          </b-media>
                        </ul>
                      </tbody>
                    </table>
                  </b-card>
                </b-card-group>
                <b-card-group deck>
                  <b-card border-variant="info" header="HR Admin" header-bg-variant="info" header-text-variant="white"
                    align="left" class="mt-2">
                    <table class="table table-borderless">
                      <tbody>
                        <ul class="list-unstyled">
                          <b-media tag="li" class="my-4">
                            <template #aside>
                              <b-img src="/images/approver.png" width="64" alt="placeholder"></b-img>
                            </template>
                            <h5 class="mt-0 mb-1">HR Admin</h5>
                            <b-badge v-if="dataPermit.dpermit.hrd_status == 'submit'" variant="info">On process
                              validating</b-badge>
                            <b-badge v-if="dataPermit.dpermit.hrd_status == 'approve'" variant="success">Permit
                              Validated</b-badge>
                            <b-badge v-if="dataPermit.dpermit.hrd_status == 'revisi'" variant="secondary">Permit
                              Revised</b-badge>
                            <p class="mt-1 mb-0" v-if="dataPermit.dpermit.message">
                              {{ dataPermit.dpermit.message }}
                            </p>
                            <span v-else>-</span>
                          </b-media>
                        </ul>
                      </tbody>
                    </table>
                  </b-card>
                </b-card-group>
              </b-col>
              <b-col lg="8" md="auto">
                <b-card-group deck>
                  <b-card border-variant="primary" :header="
                    dataPermit.dpermit.code +
                    ' - ' +
                    proposeEmployee.fullname +
                    ' ( ' +
                    proposeEmployee.emp_history.position.position_name +
                    ' ) '
                  " header-bg-variant="primary" header-text-variant="white" align="left">
                    <table class="table table-borderless">
                      <tbody>
                        <tr>
                          <th>Status</th>
                          <td>
                            <b-badge v-if="dataPermit.status == 'submit'" variant="info">On process approving</b-badge>
                            <b-badge v-if="dataPermit.status == 'approve'" variant="success">Permit Approved</b-badge>
                            <b-badge v-if="dataPermit.status == 'reject'" variant="danger">Permit Rejected</b-badge>
                            <b-badge v-if="dataPermit.status == 'revisi'" variant="secondary">Permit Revised</b-badge>
                          </td>
                        </tr>
                        <tr>
                          <th>Department</th>
                          <td>
                            {{
                              proposeEmployee.emp_history.position.department
                                .department_name
                            }}
                          </td>
                        </tr>
                        <tr>
                          <th>Branch</th>
                          <td>
                            {{ proposeEmployee.emp_history.branch.branch_name }}
                          </td>
                        </tr>
                        <tr>
                          <th>Permit Type</th>
                          <td>{{ dataPermit.permit_type.name }}</td>
                        </tr>
                        <tr>
                          <th class="fit">Date</th>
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
                          <th class="fit">Time In</th>
                          <td>{{ dataPermit.dpermit.time_in || '-' }}</td>
                        </tr>
                        <tr>
                          <th class="fit">Time Out</th>
                          <td>{{ dataPermit.dpermit.time_out || '-' }}</td>
                        </tr>
                        <tr>
                          <th class="fit">Reason</th>
                          <td>{{ dataPermit.dpermit.reason }}</td>
                        </tr>
                      </tbody>
                    </table>
                  </b-card>
                </b-card-group>
              </b-col>
            </b-row>
            <b-row v-if="dataPermit.attachment.length > 0" class="mb-2 mt-4">
              <b-col>
                <h5>Attachment</h5>
                <table class="table table-bordered">
                  <thead class="thead-dark">
                    <tr>
                      <th>file</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(attachment, index) in dataPermit.attachment" :key="index">
                      <td>
                        <a :href="attachment.url" target="_blank" rel="noopener noreferrer">
                          {{ attachment.real_name }}
                        </a>
                      </td>
                    </tr>
                  </tbody>
                </table>
              </b-col>
            </b-row>
          </b-card-body>
        </b-card>
      </div>
    </div>
    <modal-form-approval :title="modalTitle" :caption="modalCaption" :variant="buttonClicked"
      :idItemClicked="idItemClicked" @handleOk="handleOk" @handleHidden="handleHidden" />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import ModalFormApproval from "@/components/ModalFormApproval";

export default {
  metaInfo: { title: "Preview Permit" },
  props: [
    "userinfo",
    "breadcrumbItems",
    "dataPermit",
    "proposeEmployee",
    "__validating",
  ],
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormApproval,
  },
  data() {
    return {
      buttonClicked: "",
      idItemClicked: null,
      modalTitle: "",
      modalCaption: "",
    };
  },
  methods: {
    actionApprove(id) {
      this.buttonClicked = "approve";
      this.idItemClicked = id;
      this.modalTitle = "Approval Form";
      this.modalCaption = "Are you sure to approve?";

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    actionRevisi(id) {
      this.buttonClicked = "revisi";
      this.idItemClicked = id;
      this.modalTitle = "Revision Form";
      this.modalCaption = "Are you sure to revision?";

      this.$root.$emit("bv::show::modal", "modal-form-approval", "#btnShow");
    },
    handleHidden() {
      this.buttonClicked = "";
      this.idItemClicked = null;
      this.modalTitle = "";
      this.modalCaption = "";
    },
    handleOk(item) {
      this.$inertia.put(route(this.__validating, item.id), item).then(() => {
        this.buttonClicked = "";
        this.idItemClicked = null;
        this.modalTitle = "";
        this.modalCaption = "";
      });
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
  },
};
</script>
