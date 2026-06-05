<template>
  <layout :userinfo="userinfo">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ translations.sidebar_admin.position_hierarchy }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <div>
          <b-card>
            <div class="row">
              <div class="col-12">
                <div class="row">
                  <div class="col-12">
                    <b-button
                      v-b-modal.modal-add-position-level
                      class="btn btn-primary my-2 float-right"
                    >
                      <i class="fa-solid fa-plus"></i>
                      {{ translations.add }}</b-button
                    >
                  </div>
                </div>
              </div>
              <div class="col-12">
                <v-jstree
                  :data="datatree"
                  text-field-name="position"
                  whole-row
                  draggable
                  collapse
                  @item-drop="onItemDrop"
                  size="large"
                  ref="jstree"
                >
                  <template slot-scope="_">
                    <div style="display: inherit">
                      <i
                        :class="setItem(_.model, false)"
                        class="fas"
                        role="presentation"
                        v-if="!_.model.loading"
                      ></i>
                      <a
                        href="#"
                        @click.prevent="itemClick(_.model)"
                        :class="setItem(_.model)"
                        v-b-popover.hover.top="{
                          variant: 'warning',
                          title: 'No Employee',
                          content: 'There is no employee in this position.',
                          disabled:
                            _.model.position.positions_now &&
                            _.model.position.positions_now.length > 0
                        }"
                        style="text-decoration: none;"
                      >
                        <span
                          :class="{
                            'font-weight-bold': _.model.children.length > 0
                          }"
                          class="text-uppercase"
                        >
                          {{ _.model.position.position_name }}
                        </span>
                      </a>
                      <button
                        style="border: 0px; background-color: transparent; cursor: pointer;"
                        @click="showMsgBoxDelete(_.model)"
                      >
                        <i class="fa fa-remove text-muted"></i>
                      </button>
                    </div>
                  </template>
                </v-jstree>
              </div>
            </div>
          </b-card>
        </div>
      </div>
    </div>
    <div class="row my-3">
      <div class="col-12">
        <ActivityLog
          :dataActivities="dataActivities"
          typeLog="position_hierarchy"
        />
      </div>
    </div>
    <modal-detail-position-level
      :id_position="modal_detail_position_prop.id_position_open"
      :title="modal_detail_position_prop.title"
      :item="modal_detail_position_prop.item"
      :total_rows="modal_detail_position_prop.length"
      @hide="onModalHide"
    />
    <modal-form-add-position-level @on-created="reloadDataTree" />
  </layout>
</template>

<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import { tree } from "vued3tree";
import VJstree from "vue-jstree";
import ModalDetailPositionLevel from "@/components/ModalDetailPositionLevel.vue";
import ModalFormAddPositionLevel from "@/components/ModalFormAddPositionLevel.vue";
import ActivityLog from "@/components/ActivityLog.vue";

export default {
  props: [
    "meta",
    "flash",
    "breadcrumbItems",
    "userinfo",
    "translations",
    "tree",
    "dataActivities"
  ],
  metaInfo: { title: "Admin Position Hierarchy" },
  data() {
    return {
      datatree: [],
      modal_detail_position_prop: {
        id_position_open: null,
        title: null,
        length: 0
      },
      url_index: "position-hierarchy.index",
      url_update_data: "position-hierarchy.update",
      url_delete_data: "position-hierarchy.delete"
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    tree,
    VJstree,
    ModalDetailPositionLevel,
    ModalFormAddPositionLevel,
    ActivityLog
  },
  created() {
    this.datatree = [...this.tree];
  },
  mounted() {
    // this.asyncData = [this.$refs.jstree.initializeLoading()];
  },
  methods: {
    setItem(model, notIcon = true) {
      const hasChildren = model.children.length > 0;
      const hasEmptyPositions =
        model.position.positions_now &&
        model.position.positions_now.length === 0;

      const iconPrefix = notIcon ? "" : "fa-";
      const icon = hasEmptyPositions ? "exclamation-triangle" : "circle-dot";
      const textClass = hasChildren ? "text-primary" : "text-muted";
      const warningClass = hasEmptyPositions ? "text-warning" : null;
      const text = warningClass ?? textClass;

      return `${text} ${iconPrefix}${icon}`;
    },
    onItemDrop(node, item, draggedItem) {
      //   console.log(item.id_position, draggedItem.id_position);
      axios
        .put(route(this.url_update_data, draggedItem.id), {
          id_supervisor: item.id_position
        })
        .then(response => {
          if (response.data.status == 200) {
            this.pageFlashes.success = response.data.message;
            this.datatree = [
              ...this.datatree.map(item => ({
                ...item,
                id_supervisor:
                  item.id === response.data.position_level.id
                    ? response.data.position_level.id_supervisor
                    : item.id_supervisor
              }))
            ];
            this.$refs.jstree.initializeDataItem(this.datatree);
          } else {
            this.pageFlashes.success = response.data.message;
          }
          this.$refs.jstree.handleAsyncLoad(this.datatree, this.$refs.jstree);
        });
    },
    itemClick(item) {
      this.modal_detail_position_prop.id_position_open = item.id_position;
      this.modal_detail_position_prop.title = item.position.position_name;
      this.modal_detail_position_prop.item = item;
      this.modal_detail_position_prop.length =
        item.position.positions_now.length ?? 0;
      console.log(item.position.position_name + " clicked !");
      this.$bvModal.show("modal-detail-position-level");
    },
    customItemClick(node) {
      console.log(node);
    },
    onModalHide(hasUpdate) {
      if (hasUpdate) this.reloadDataTree();
    },
    reloadDataTree() {
      this.$inertia.replace(this.route(this.url_index), {
        only: ["tree"],
        preserveState: false,
        preserveScroll: false
      });
      this.$refs.jstree.handleAsyncLoad(this.datatree, this.$refs.jstree);
    },
    showMsgBoxDelete: function(item) {
      this.$bvModal
        .msgBoxConfirm(
          `Please confirm that you want to remove ${item.position.position_name} from hierarchy.`,
          {
            title: "Please Confirm",
            size: "sm",
            buttonSize: "sm",
            okVariant: "danger",
            okTitle: "YES",
            cancelTitle: "NO",
            footerClass: "p-2",
            hideHeaderClose: false,
            centered: true
          }
        )
        .then(value => {
          value && this.submitDelete(item.id);
        })
        .catch(err => {
          // An error occurred
        });
    },
    submitDelete(id) {
      this.$inertia.delete(route("position-hierarchy.delete", id));
    }
  }
};
</script>
