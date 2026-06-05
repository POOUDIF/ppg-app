<template>
  <layout :userinfo="userinfo" :notif="notif">
    <flash-msg />
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
      <h1 class="h3 mb-0 text-gray-800">{{ translations_ref.emp_device }} {{ employee.fullname }}</h1>
    </div>
    <breadcrumb :items="breadcrumbItems" />
    <div class="row">
      <div class="col-12">
        <div>
          <b-card>
            <keep-alive>
              <div class="row">
                <div class="col-12">
                  <div class="row">
                    <div class="col-12">
                      <b-button
                        size="sm"
                        class="float-right"
                        v-b-modal.modal-form-employee-device
                        :disabled="disabledBtn"
                        variant="primary"
                        @click="itemClicked = null"
                        ><i class="fa fa-plus"></i
                      ></b-button>
                    </div>
                  </div>
                  <div class="table-responsive">
                    <table class="table mt-4">
                      <thead>
                        <tr>
                          <th scope="col">#</th>
                          <th scope="col">Token</th>
                          <th scope="col">Fingerprint ID</th>
                          <th scope="col">{{ translations_ref.device_name }}</th>
                          <th scope="col">Used</th>
                          <th scope="col">{{ translations_ref.action }}</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr
                          v-for="(item, index) in dataEmpDevices"
                          :key="item.id"
                        >
                          <th scope="row">
                            {{ index + 1 }}
                          </th>
                          <td>
                            {{ item.token }}
                          </td>
                          <td>
                            {{ item.fingerprint_id }}
                          </td>
                          <td>
                            {{ item.device_name }}
                          </td>
                          <td>
                            {{ item.is_used ? "Used" : "Not Used" }}
                          </td>
                          <td>
                            <b-button-group size="sm">
                              <b-button
                                v-b-modal.modal-form-employee-device
                                variant="primary"
                                @click="itemClicked = index"
                                ><i class="fa fa-edit" aria-hidden="true"></i
                              ></b-button>
                              <b-button
                                href="#"
                                variant="danger"
                                @click="showMsgBoxDelete(item.id, employee.id)"
                                ><i
                                  class="fa fa-trash-alt"
                                  aria-hidden="true"
                                ></i
                              ></b-button>
                            </b-button-group>
                          </td>
                        </tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </keep-alive>
          </b-card>
        </div>
      </div>
    </div>
    <modal-form-employee-device
      :indexEmpDevice="itemClicked"
      :id_employee="employee.id"
      :errors="errors"
    />
  </layout>
</template>
<script>
import Layout from "@/Shared/UserLayout"; //import layouts
import FlashMsg from "@/components/Alert";
import Breadcrumb from "@/components/Breadcrumb";
import mapValues from "lodash/mapValues";
import ModalFormEmployeeDevice from "@/components/ModalFormEmployeeDevice.vue";

export default {
  props: [
    "meta",
    "flash",
    "breadcrumbItems",
    "dataEmpDevices",
    "employee",
    "userinfo",
    "errors",
    "limit_device",
    "translations_ref"
  ],
  metaInfo: { title: "Employee Device" },
  data() {
    return {
      itemClicked: null,
      form: {},
      disabledBtn: false,
      title: this.translations_ref.emp_device
    };
  },
  components: {
    Layout,
    FlashMsg,
    Breadcrumb,
    ModalFormEmployeeDevice,
  },
  updated: function () {
    this.$nextTick(function () {
      this.disabledBtn =
        this.dataEmpDevices.length >= this.limit_device.max ? true : false;
    });
  },
  mounted: function () {
    this.$nextTick(function () {
      this.disabledBtn =
        this.dataEmpDevices.length >= this.limit_device.max ? true : false;
    });
  },
  methods: {
    submitDelete(id, id_employee) {
      this.$inertia.delete(route("employee.device.destroy", [id, id_employee]));
    },
    showMsgBoxDelete: function (id, id_employee) {
      this.$bvModal
        .msgBoxConfirm(this.translations_ref.msg_delete_device, {
          title: "Please Confirm",
          size: "sm",
          buttonSize: "sm",
          okVariant: "danger",
          okTitle: this.translations_ref.yes,
          cancelTitle: this.translations_ref.no,
          footerClass: "p-2",
          hideHeaderClose: false,
          centered: true,
        })
        .then((value) => {
          value && this.submitDelete(id, id_employee);
        })
        .catch((err) => {
          // An error occurred
        });
    },
    reset() {
      this.form = mapValues(this.form, () => null);
    },
  },
};
</script>
