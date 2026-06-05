<template>
  <div>
    <b-row>
      <b-col>
        <div class="card mb-4">
          <div
            class="card-header py-3 d-flex flex-row align-items-center justify-content-between"
          >
            <h6 class="m-0 font-weight-bold text-primary">History Log</h6>
          </div>
          <div class="card-body">
            <div class="overflow-auto" style="height: 218px">
              <timeline v-if="typeLog == 'employee'">
                <timeline-item
                  v-for="(itemActivity, index) in dataActivities"
                  :key="index"
                  :bg-color="timelinecolor[itemActivity.properties.status]"
                >
                  <strong>
                    {{ itemActivity.subject.nik }} |
                    {{ itemActivity.subject.firstname }}
                    {{ itemActivity.subject.lastname }}
                    {{ itemActivity.description }}
                    by
                    <span class="text-danger font-bold">{{
                      itemActivity.causer.email
                    }}</span>
                    <span class="float-right">
                      <small class="text-muted">
                        <em>
                          {{
                            itemActivity.created_at | moment("D/M/YY, h:mm a")
                          }}
                        </em>
                      </small>
                    </span>
                  </strong>
                </timeline-item>
              </timeline>
              <timeline v-else>
                <timeline-item
                  v-for="(itemActivity, index) in dataActivities"
                  :key="index"
                  :bg-color="timelinecolor[itemActivity.properties.status]"
                >
                  <strong>
                    {{ titleLog(itemActivity) }}
                    <span class="float-right">
                      <small class="text-muted">
                        <em>
                          {{
                            itemActivity.created_at | moment("D/M/YY, h:mm a")
                          }}
                        </em>
                      </small>
                    </span>
                  </strong>
                  <p>
                    <small class="text-muted">
                      {{ itemActivity.description }}
                    </small>
                  </p>
                </timeline-item>
              </timeline>
            </div>
          </div>
        </div>
      </b-col>
    </b-row>
  </div>
</template>
<script>
import { Timeline, TimelineItem, TimelineTitle } from "vue-cute-timeline";

export default {
  props: ["dataActivities", "typeLog"],
  components: {
    Timeline,
    TimelineItem,
    TimelineTitle,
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
  methods: {
    titleLog(item) {
      let title = null;
      switch (this.typeLog) {
        case "leave":
          title = item.subject.dleave.code;
          break;
        case "permit":
          title = item.subject.dpermit.code;
          break;
        default:
          title = "Log";
          break;
      }
      return title;
    },
  },
};
</script>
