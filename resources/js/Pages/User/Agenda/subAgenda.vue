<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">
        {{ translations_agenda.agenda + " " + translations_agenda.employee }}
      </h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <b-card
          :title="agendaTitle(subAgenda.title, subAgenda.agenda.agenda_date)"
          class="mb-4"
        >
          <b-row>
            <b-col lg="auto" md="auto">
              <b-list-group flush>
                <b-list-group-item>
                  <strong>{{ translations_agenda.employee }} :</strong>
                  <b-badge variant="primary"
                    ><h6 class="my-0">
                      {{
                        subAgenda.agenda.employee.fullname +
                        " (" +
                        subAgenda.agenda.employee.position_now.position
                          .position_name +
                        " - " +
                        subAgenda.agenda.employee.position_now.branch
                          .branch_name +
                        ")"
                      }}
                    </h6></b-badge
                  >
                </b-list-group-item>
                <b-list-group-item>
                  <strong>{{ translations_agenda.desc }} :</strong>
                  <div class="card-description" v-if="subAgenda.description">
                    <p class="text-justify">{{ subAgenda.description }}</p>
                  </div>
                  <span v-else class="mx-2">-</span>
                </b-list-group-item>
              </b-list-group>
            </b-col>
          </b-row>
          <b-row>
            <b-col md="6">
              <b-list-group flush>
                <b-list-group-item>
                  <strong>{{ translations_agenda.check_in }} :</strong>
                  <b-badge pill variant="info"
                    ><h6 class="my-0">
                      {{ subAgenda.time_in | moment("DD/MM/YYYY, hh:mm a") }}
                    </h6></b-badge
                  >
                  <br />
                  <b-row
                    v-if="subAgenda.lat_in && subAgenda.lng_in"
                    class="mt-3"
                  >
                    <b-col class="d-flex justify-content-end">
                      <iframe
                        width="150px"
                        height="150px"
                        frameborder="0"
                        scrolling="yes"
                        :src="`https://maps.google.com/maps?q=${subAgenda.lat_in},${subAgenda.lng_in}&hl=id&z=15&amp;output=embed`"
                      >
                      </iframe>
                    </b-col>

                    <b-col v-if="subAgenda.file_in">
                      <!-- <b-card-body v-if="subAgenda.file_in"> -->
                      <img
                        :id="'popover-file-in-' + subAgenda.id"
                        v-if="subAgenda.file_in"
                        :src="
                          subAgenda.file_in
                            ? subAgenda.file_in.length > 100
                              ? subAgenda.file_in
                              : route('download.agenda-checkInOut', {
                                  name: subAgenda.file_in,
                                  employeeAgenda: subAgenda.id_emp_agenda,
                                })
                            : ''
                        "
                        alt="image check in"
                        width="200px"
                        class="img-thumbnail"
                      />
                      <b-popover
                        v-if="subAgenda.file_in"
                        :target="'popover-file-in-' + subAgenda.id"
                        triggers="hover"
                      >
                        <img
                          v-if="subAgenda.file_in"
                          :src="
                            subAgenda.file_in
                              ? subAgenda.file_in.length > 100
                                ? subAgenda.file_in
                                : route('download.agenda-checkInOut', {
                                    name: subAgenda.file_in,
                                    employeeAgenda: subAgenda.id_emp_agenda,
                                  })
                              : ''
                          "
                          alt="image check in"
                          width="300px"
                          class="img-thumbnail"
                        />
                      </b-popover>
                      <!-- </b-card-body> -->
                    </b-col>
                  </b-row>
                </b-list-group-item>
                <b-list-group-item>
                  <strong>{{ translations_agenda.check_out }} :</strong>
                  <b-badge pill variant="info"
                    ><h6 class="my-0">
                      {{ subAgenda.time_out | moment("DD/MM/YYYY, hh:mm a") }}
                    </h6></b-badge
                  >
                  <br />
                  <b-row
                    v-if="subAgenda.lat_out && subAgenda.lng_out"
                    class="mt-3"
                  >
                    <b-col class="d-flex justify-content-end">
                      <iframe
                        width="150px"
                        height="150px"
                        frameborder="0"
                        scrolling="no"
                        :src="`https://maps.google.com/maps?q=${subAgenda.lat_out},${subAgenda.lng_out}&hl=id&z=15&amp;output=embed`"
                      >
                      </iframe>
                    </b-col>
                    <b-col v-if="subAgenda.file_out">
                      <!-- <b-card-body v-if="subAgenda.file_out"> -->
                      <img
                        :id="'popover-file-out-' + subAgenda.id"
                        v-if="subAgenda.file_out"
                        :src="
                          subAgenda.file_out.length > 100
                            ? subAgenda.file_out
                            : route('download.agenda-checkInOut', {
                                name: subAgenda.file_out,
                                employeeAgenda: subAgenda.id_emp_agenda,
                              })
                        "
                        alt="image check out"
                        width="200px"
                        class="img-thumbnail"
                      />
                      <b-popover
                        :target="'popover-file-out-' + subAgenda.id"
                        triggers="hover"
                      >
                        <img
                          v-if="subAgenda.file_out"
                          :src="
                            subAgenda.file_out.length > 100
                              ? subAgenda.file_out
                              : route('download.agenda-checkInOut', {
                                  name: subAgenda.file_out,
                                  employeeAgenda: subAgenda.id_emp_agenda,
                                })
                          "
                          alt="image check out"
                          width="300px"
                          class="img-thumbnail"
                        />
                      </b-popover>
                      <!-- </b-card-body> -->
                    </b-col>
                  </b-row>
                </b-list-group-item>
              </b-list-group>
            </b-col>
          </b-row>

          <!-- HOPES Integration Info -->
          <b-row v-if="subAgenda.ppk" class="mt-3">
            <b-col>
              <hr />
              <div class="d-flex align-items-center justify-content-between mb-2">
                <h6 class="font-weight-bold text-muted mb-0">HOPES - Hana on AHO</h6>
                <b-button
                  v-if="subAgenda.ppk && subAgenda.cix_no"
                  size="sm"
                  variant="outline-warning"
                  :disabled="isResyncing || hopesCurrentStatus === 'success'"
                  @click="triggerResync"
                >
                  <b-spinner small v-if="isResyncing"></b-spinner>
                  <i v-else class="fa fa-refresh"></i>
                  {{ isResyncing ? 'Scheduling...' : 'Re-sync HOPES' }}
                </b-button>
              </div>
              <b-list-group flush>
                <b-list-group-item>
                  <b-row>
                    <b-col cols="3"><strong>PPK:</strong></b-col>
                    <b-col>{{ subAgenda.ppk }}</b-col>
                  </b-row>
                </b-list-group-item>
                <b-list-group-item v-if="subAgenda.cix_no">
                  <b-row>
                    <b-col cols="3"><strong>No. Customer:</strong></b-col>
                    <b-col>
                      {{ subAgenda.cix_no }}
                      <span v-if="subAgenda.cust_nm" class="text-muted ml-1">({{ subAgenda.cust_nm }})</span>
                    </b-col>
                  </b-row>
                </b-list-group-item>
                <b-list-group-item v-if="subAgenda.main_cd">
                  <b-row>
                    <b-col cols="3"><strong>Kode Kunjungan:</strong></b-col>
                    <b-col>{{ subAgenda.main_cd }} / {{ subAgenda.sub_cd || '-' }}</b-col>
                  </b-row>
                </b-list-group-item>
                <b-list-group-item v-if="subAgenda.prom_dt">
                  <b-row>
                    <b-col cols="3"><strong>Tanggal Janji Bayar:</strong></b-col>
                    <b-col>{{ subAgenda.prom_dt | moment("DD/MM/YYYY") }}</b-col>
                  </b-row>
                </b-list-group-item>
                <b-list-group-item>
                  <b-row>
                    <b-col cols="3"><strong>HOPES Sync:</strong></b-col>
                    <b-col>
                      <b-badge :variant="hopesStatusVariant">
                        {{ hopesCurrentStatus || 'Belum Sync' }}
                      </b-badge>
                      <small v-if="subAgenda.hopes_synced_at" class="text-muted ml-2">
                        {{ subAgenda.hopes_synced_at | moment("DD/MM/YYYY, hh:mm a") }}
                      </small>
                    </b-col>
                  </b-row>
                </b-list-group-item>
              </b-list-group>
            </b-col>
          </b-row>

        </b-card>

        <!-- Comment Form -->
        <b-card
          class="mb-4 shadow-sm"
          title="Add a Comment"
          header-bg-variant="info"
          header-text-variant="white"
        >
          <b-overlay :show="loading" rounded="sm">
            <b-form @submit.prevent="createComment">
              <b-form-group label="Your Comment" label-for="comment-input">
                <b-form-textarea
                  id="comment-input"
                  v-model="form.comment"
                  placeholder="Enter your comment here..."
                  rows="3"
                  required
                ></b-form-textarea>
              </b-form-group>
              <b-button type="submit" variant="primary" :disabled="loading">
                <i class="fa fa-paper-plane"></i> Submit
              </b-button>
            </b-form>
          </b-overlay>
        </b-card>

        <b-card
          class="mb-4 shadow-sm"
          title="Conversation History"
          header-bg-variant="secondary"
          header-text-variant="white"
        >
          <b-overlay :show="loading" rounded="sm">
            <div class="conversation-container">
              <div
                v-for="(comment, index) in comments"
                :key="index"
                :class="[
                  'chat-bubble',
                  comment.employee.id === userinfo.id_employee
                    ? 'right'
                    : 'left',
                ]"
              >
                <div
                  v-if="editingComment && editingComment.id === comment.id"
                  class="chat-content"
                >
                  <b-form @submit.prevent="updateComment">
                    <b-form-group>
                      <b-form-textarea
                        v-model="form.comment"
                        rows="3"
                        required
                      ></b-form-textarea>
                    </b-form-group>
                    <b-button type="submit" variant="primary" size="sm">
                      <i class="fa fa-save"></i> Save
                    </b-button>
                    <b-button variant="secondary" size="sm" @click="cancelEdit">
                      <i class="fa fa-times"></i> Cancel
                    </b-button>
                  </b-form>
                </div>

                <div v-else class="chat-content">
                  <div class="d-flex align-items-center mb-1">
                   
                    <b-avatar
                      :src="comment.employee.user.config.photo_url"
                      variant="light"
                      class="mr-2"
                    ></b-avatar>
                    <div>
                      <h5 class="font-weight-bold mb-0">
                        <u>
                          {{
                            comment.employee.firstname +
                            " " +
                            comment.employee.lastname
                          }}
                        </u>
                      </h5>
                      <small>{{
                        "(" +
                        comment.employee.position_now.position.position_name +
                        " - " +
                        comment.employee.position_now.branch.branch_name +
                        ")"
                      }}</small>
                    </div>
                  </div>
                  <p class="my-2">{{ comment.body }}</p>
                  <small
                    :class="
                      comment.employee.id === userinfo.id_employee
                        ? 'text-light'
                        : 'text-muted'
                    "
                    ><i class="fa fa-clock mr-1"></i
                    >{{
                      comment.created_at | moment("DD-MM-YYYY, hh:mm a")
                    }}</small
                  ><b-badge
                    pill
                    variant="info"
                    class="ml-2"
                    v-if="comment.created_at != comment.updated_at"
                    >Edited</b-badge
                  >
                  
                  <div
                    v-if="comment.employee.id === userinfo.id_employee"
                    class="comment-actions mt-2"
                  >
                    <span class="action-text" @click="editComment(comment)"
                      ><i class="fa fa-edit"></i> Edit</span
                    >
                    <span class="action-text" @click="confirmDelete(comment)">
                      <i class="fa fa-trash"></i> Delete</span
                    >
                  </div>
                </div>
              </div>
              <div v-if="comments.length === 0" class="text-center text-muted">
                No comments yet.
              </div>
            </div>
          </b-overlay>
        </b-card>
        <!-- Delete Confirmation Modal -->
        <b-modal
          id="delete-confirmation-modal"
          title="Confirm Deletion"
          ok-title="Yes"
          ok-variant="danger"
          cancel-title="No"
          @ok="deleteCommentConfirmed"
        >
          Are you sure you want to delete this comment?
        </b-modal>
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
    "breadcrumbItems",
    "userinfo",
    "subAgenda",
    "errors",
    "type",
    "translations_agenda",
  ],
  metaInfo: { title: "Agenda" },
  data() {
    return {
      myLocation: {},
      form: {
        comment: "",
      },
      loading: false,
      comments: [],
      editingComment: null,
      commentToDelete: null,
      isResyncing: false,
      hopesCurrentStatus: this.subAgenda.hopes_sync_status || null,
    };
  },
  computed: {
    hopesStatusVariant() {
      if (this.hopesCurrentStatus === 'success') return 'success';
      if (this.hopesCurrentStatus === 'failed')  return 'danger';
      if (this.hopesCurrentStatus === 'pending') return 'warning';
      return 'secondary';
    },
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
  },

  mounted() {
    this.fetchComments();
    moment.locale(this.userinfo.config.locale);
    Promise.all([this.getLocation()]).then((results) => {
      const { lat, lng } = results[0];

      this.myLocation = {
        lat,
        lng,
      };
    });
  },

  watch: {
    // Watch for changes in subAgenda ID to refetch comments
    'subAgenda.id': function () {
      this.fetchComments();
    },
  },
  methods: {
    async getLocation() {
      return await this.$getLocation({
        enableHighAccuracy: true,
      });
    },

    // Fetch all comments for the sub-agenda
    async fetchComments() {
      this.loading = true;
      try {
        const response = await axios.get(
          route("profile.agenda.comments", this.subAgenda.id)
        );
        this.comments = response.data;
      } catch (error) {
        console.error("Error fetching comments:", error);
        this.loading = false;
      } finally {
        this.loading = false;
      }
    },

    // Create a new comment
    async createComment() {
      this.loading = true;
      if (this.editingComment) {
        this.updateComment();
        return;
      }

      try {
        this.loading = true;
        const response = await axios.post(
          route("profile.agenda.store.comment"),
          {
            id_sub_agenda: this.subAgenda.id,
            body: this.form.comment,
            id_emp_owner_agenda: this.subAgenda.agenda.id_employee,
          }
        );

        this.comments = [response.data, ...this.comments];
        this.form.comment = "";
        this.loading = false;
      } catch (error) {
        console.error("Error creating comment:", error);
        this.loading = false;
      } finally {
        this.loading = false;
      }
    },

    // Set the comment to be edited
    editComment(comment) {
      this.editingComment = comment;
      this.form.comment = comment.body;
    },

    // Cancel editing mode
    cancelEdit() {
      this.editingComment = null;
      this.form.comment = "";
    },

    // Update an existing comment
    async updateComment() {
      try {
        this.loading = true;
        const response = await axios.put(
          route("profile.agenda.update.comment", this.editingComment.id),
          {
            body: this.form.comment,
          }
        );

        const updatedComment = response.data;

        this.comments = _.map(this.comments, (item) => {
          if (item.id === updatedComment.id) {
            item = { ...updatedComment };
          }
          return item;
        });

        this.editingComment = null;
        this.form.comment = "";
        this.loading = false;
      } catch (error) {
        console.error("Error updating comment:", error);
        this.loading = false;
      } finally {
        this.loading = false;
      }
    },

    // Show confirmation modal before deleting a comment
    confirmDelete(comment) {
      this.commentToDelete = comment;
      this.$bvModal.show("delete-confirmation-modal");
    },

    // Handle confirmed deletion
    async deleteCommentConfirmed() {
      this.loading = true;
      try {
        if (this.commentToDelete) {
          await axios.delete(
            route("profile.agenda.destroy.comment", this.commentToDelete.id)
          );
          this.comments = this.comments.filter(
            (comment) => comment.id !== this.commentToDelete.id
          );
          this.commentToDelete = null;
        }
      } catch (error) {
        console.error("Error deleting comment:", error);
        this.loading = false;
      } finally {
        this.loading = false;
      }
    },

    agendaTitle(title, date) {
      return title + " (" + moment(date).format("dddd, MMMM Do YYYY") + ")";
    },

    async triggerResync() {
      this.isResyncing = true;
      try {
        const response = await axios.post(
          route("agenda.sub-agenda.hopes-resync", this.subAgenda.id)
        );
        this.hopesCurrentStatus = response.data.hopes_sync_status;
        this.$bvToast.toast(response.data.message, {
          title: "HOPES Re-sync",
          variant: "success",
          solid: true,
          autoHideDelay: 4000,
        });
      } catch (error) {
        const msg =
          error.response && error.response.data
            ? error.response.data.message
            : "Gagal menjadwalkan re-sync.";
        this.$bvToast.toast(msg, {
          title: "HOPES Re-sync",
          variant: "danger",
          solid: true,
        });
      } finally {
        this.isResyncing = false;
      }
    },
  },
};
</script>
<style scoped>
.list-group-item {
  background-color: transparent;
  border: none;
}

.card-description {
  padding: 1rem;
  background-color: #f8f9fa;
  border-radius: 0.25rem;
  margin-top: 1rem;
}

.conversation-container {
  max-height: 400px;
  overflow-y: auto;
  padding: 2rem;
  background-color: #ffffff;
  border-radius: 10px;
  box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.1);
  display: flex;
  flex-direction: column;
  align-items: flex-start; /* Align left by default */
}

.chat-bubble {
  display: flex;
  flex-direction: column;
  padding: 10px 15px;
  margin-bottom: 15px;
  border-radius: 15px;
  max-width: 60%;
  position: relative;
  color: #343a40;
}

.chat-bubble.left {
  align-self: flex-start;
  background-color: #e9ecef;
}

.chat-bubble.right {
  align-self: flex-end;
  background-color: #9991c9;
  color: white;
}

.chat-content {
  word-wrap: break-word;
}

.chat-bubble.right .chat-content h6 {
  color: #fff;
}

.chat-bubble::before {
  content: "";
  position: absolute;
  width: 0;
  height: 0;
  border-style: solid;
}

.chat-bubble.left::before {
  top: 10px;
  left: -9px;
  border-width: 10px 10px 10px 0;
  border-color: transparent #e9ecef transparent transparent;
}

.chat-bubble.right::before {
  top: 10px;
  right: -9px;
  border-width: 10px 0 10px 10px;
  border-color: transparent transparent transparent #9991c9;
}

.comment-actions {
  display: flex;
  justify-content: center;
  margin-top: 10px;
  gap: 15px; /* Adjust the spacing between the actions */
}

.action-text {
  color: #ecf1cb;
  cursor: pointer;
  font-weight: 500;
  text-align: center;
}

.action-text:hover {
  text-decoration: underline;
}

.shadow-sm {
  box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075) !important;
}

.font-weight-bold {
  font-weight: 600 !important;
}

.text-muted {
  color: #6c757d !important;
}

.text-justify {
  text-align: justify;
}

/* Media query for mobile devices */
@media (max-width: 576px) {
  .chat-bubble {
    max-width: 100%; /* Make the chat bubbles fill the container width */
    margin-left: 0;
    margin-right: 0;
  }
}
</style>