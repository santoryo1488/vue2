<template>
  <div class="kw-content-select-new">
    <div class="kw-header-select">
      <div class="col-3" style="display:flex;align-items:center;padding-left:2%;">
        <div v-if="alogos.length" style="display:flex;">
          <div
            v-for="(logo, index) in alogos"
            :key="index"
            style="padding:0 6px;"
          >
          <a :href="logo.href ? logo.href : '#'" target="_blank">
            <img
              :src="logo.img"
              :width="logo.width"
              :height="logo.height"
              alt=""
            />
            </a>
          </div>
        </div>
      </div>

      <div class="col-6 kw-main-entry-header-text-new-container">
        <div
          class="kw-main-entry-header-text-new"
          style="display:flex;justify-content:center;align-items:center;"
        >
          <p class="kw-main-entry-text" style="margin:0">
            {{ titleSys }}
          </p>
        </div>
      </div>
      <div
        class="col-3"
        style="align-items:center;display:flex;justify-content:space-between;padding-right:2%;"
      >
        <div class="kw-clock-container">
          <kw-clock class="kw-main-entry-text" :visible="true" />
        </div>

        <dx-button icon="runner" styling-mode="text" @click="logout" />
      </div>
    </div>

    <div v-if="!skipServiceSelection" class="kw-modules-container">
      <dx-scroll-view class="kw-mod-sel-scroll" show-scrollbar="onHover">
        <div :style="contentStyle">
          <div class="kw-modules-content">
            <!-- левая колонка -->
            <div
              class="kw-content-list"
              style="display:flex;flex-direction:column;align-items:center;"
            >
              <div style="width:100%">
                <div class="kw-list">
                  <div class="kw-content-col">

                    <!-- КОМДИВ -->
                    <div @click="selectService('komdiw')" class="kw-content-col-item">
                      <div>
                        <div class="kw-img-container">
                          <svg width="32" height="32">
                            <use :xlink:href="services.komdiw.image.src"></use>
                          </svg>
                        </div>
                      </div>
                      <div class="kw-content-col-item-text">
                        <b>КОМДИВ</b>
                        <div>Система управления данными для учета и контроля</div>
                      </div>
                    </div>

                    <!-- АДМИН -->
                    <div @click="selectService('admin')" class="kw-content-col-item">
                      <div>
                        <div class="kw-img-container">
                          <svg width="32" height="32">
                            <use :xlink:href="services.admin.image.src"></use>
                          </svg>
                        </div>
                      </div>
                      <div class="kw-content-col-item-text">
                        <b>Административная панель</b>
                        <div>Управление пользователями и безопасностью</div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
                    <!-- правая колонка -->
                  <div
                  class="kw-content-list"
                  style="display:flex;flex-direction:column;align-items:center;"
                >
                  <div style="width:100%">
                    <div class="kw-list">
                      <div class="kw-content-col">

                    <!-- АРХИВ -->
                    <div @click="selectService('archive')" class="kw-content-col-item">
                      <div>
                        <div class="kw-img-container">
                          <svg width="32" height="32">
                            <use :xlink:href="services.archive.image.src"></use>
                          </svg>
                        </div>
                      </div>
                      <div class="kw-content-col-item-text">
                        <b>АНАЛИТИЧЕСКИЕ ВИПы</b>
                        <div>Визуальные информационные панели</div>
                      </div>
                    </div>

                    <!-- ГИСП -->
                    <div @click="selectService('gisp')" class="kw-content-col-item">
                      <div>
                        <div class="kw-img-container">
                          <svg width="32" height="32">
                            <use :xlink:href="services.gisp.image.src"></use>
                          </svg>
                        </div>
                      </div>
                      <div class="kw-content-col-item-text">
                        <b>ГИСП</b>
                        <div>Государственная информационная система промышленности</div>
                      </div>
                    </div>

                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </dx-scroll-view>
    </div>

    <div v-else class="kw-modules-container">
      <dx-load-panel
        :visible="true"
        :show-indicator="true"
        :show-pane="false"
        :shading="false"
        message="Переход к выбору ролей..."
        container=".kw-modules-container"
      />
    </div>
  </div>
</template>

<script>
import axios from 'axios'
import { DxButton, DxLoadPanel, DxScrollView } from 'devextreme-vue'
import KwClock from "./library/mics/KwClock.vue"

export default {
  name: 'KwServiceSelection',

  components: {
    DxButton,
    DxLoadPanel,
    DxScrollView,
    KwClock
  },

  props: {
    appData: Object,
    logos: {
    type: Array,
    default: () => []
    },
    skipServiceSelection: {
      type: Boolean,
      default: false
    }
  },

  data() {
    return {
      windowWidth: window.innerWidth,
      loadVisPanel: false,
      positionLoad: { of: 'window' },

      services: {
      komdiw: {
        image: { src: '/css/sprite.svg#icon-object' }
      },
      admin: {
        image: { src: '/css/sprite.svg#icon-mngAccess' }
      },
      archive: {
        image: { src: '/css/sprite.svg#icon-documents' }
      },
      gisp: {
        image: { src: '/css/sprite.svg#icon-applications' }
      }
      }
    }
  },

  computed: {
    alogos() {
      return this.appData?.welcomelogos || this.logos || []
    },

    titleSys() {
      return this.windowWidth <= 900
        ? this.appData?.shorttitle || 'СУД'
        : this.appData?.title || 'СИСТЕМА УПРАВЛЕНИЯ ДАННЫМИ'
    },

    contentStyle() {
      return this.windowWidth <= 900
        ? 'display:flex;justify-content:center;'
        : 'display:flex;justify-content:space-evenly;'
    }
  },

  methods: {
    selectService(code) {
      console.log(code)
      this.$emit('select-service', {
        code,
        title: this.getServiceTitle(code)
      })
    },

    getServiceTitle(code) {
      return {
        komdiw: 'КОМДИВ',
        admin: 'Административная панель',
        archive: 'АНАЛИТИЧЕСКИЕ ВИПы',
        gisp: 'ГИСП'
      }[code]
    },

    cleanupAndRedirect() {
      localStorage.removeItem('user')
      localStorage.removeItem('access_token')
      sessionStorage.clear()
      window.location.href = '/start'
    },

    logout() {
      window.onpopstate = null

      try {
        axios.get('/api/auth/logout', {
          params: { clear: false, log_id: -1 },
          withCredentials: true
        }).catch(() => {})
      } catch (e) {}

      localStorage.removeItem('user')
      localStorage.removeItem('access_token')
      sessionStorage.clear()

      try {
        delete axios.defaults.headers.common.Authorization
        delete axios.defaults.headers.common.authorization
      } catch (e) {}

      this.$emit('quit')
    },
    forceSelectDefaultService() {
      this.selectService('komdiw')
    }
  },

  mounted() {
    window.onresize = () => {
      this.windowWidth = window.innerWidth
    }

    if (this.skipServiceSelection) {
      this.forceSelectDefaultService()
    }

    history.pushState(null, null, location.href)
    window.onpopstate = () => history.go(1)
  },

  beforeDestroy() {
    window.onresize = null
    window.onpopstate = null
  }
}
</script>

<style scoped>
.kw-empty {
  font-size: 2rem;
  font-weight: bold;
}

.kw-header {
  width:60%;
}

.kw-list {
  margin: auto;
  width: 80%;
}

.kw-main-entry-text {
  color: #2C3756;
  font-size: 16px;
  font-weight: 700;
  margin-bottom: 0;
  text-align: center;
}

.kw-content-col {
  border-top: 2px solid #D9D9D9;
  padding-top: 10px;
  text-align: initial;
}

.kw-content-col-item {
  display: flex;
  padding: 20;
  text-shadow: 0px 3px 5px rgba(175, 175, 175, 0.6);
}

.kw-content-col-item:hover {
  background-color: rgba(217, 217, 217, 0.15);
  cursor: pointer;
}

.kw-content-col-item:focus {
  background-color: rgba(217, 217, 217, 0.15);
}

.kw-content-col-item-text {
  display: flex;
  flex-direction: column;
  padding: 10px;
  overflow: auto;
}

.kw-modules-content {
  width: 80%;
  text-align: center;
  font-size: 0.9rem;
  display: flex;
}

.kw-content-list {
  flex: 1 1 50%;
  width: 100%;
}

.kw-img-container {
  border-radius: 50%;
  background: var(--background-module-icon);
  display: flex;
  justify-content: center;
  align-items: center;
  width: 48px;
  height: 48px;
  box-shadow: 0px 3px 5px rgba(175, 175, 175, 0.6);
}

.kw-main-entry-header-text-new {
  color: #2C3756;
  font-size: 16px;
  margin-bottom: 0;
  text-align: center;
}

.kw-main-entry-header-text-new-container {
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.kw-content-select-new {
  width: 100%;
  height: 100%;
  background: #FFFFFF;
  border-radius: unset;
  color: #2C3756;
}

.kw-header-select {
  height: 10%;
  display: flex;
  box-shadow: 0px 5px 10px #D9D9D9;
  position: fixed;
  width: 100%;
  top: 0;
  left: 0;
  align-items: center;
  background: #fff;
  z-index: 1000;
}

.kw-modules-container {
  padding-top: 10%;
  height: 100%;
}

.kw-mod-sel-scroll {
  height: 100%;
  padding-bottom: 5%;
}

.kw-clock-container {
  display: flex;
  align-items: center;
  height: 100%;
}

</style>

<style>
.kw-content-select-new .kw-dropbtn-user-select .dx-button-content .dx-icon {
  font-size: 18px !important;
  padding-top: 1px !important;
  color: #2C3756 !important;
}

.kw-content-select-new .kw-dropbtn-user-select .dx-button-content .dx-button-text {
  font-size: 16px !important;
  color: #2C3756 !important;
  font-weight: bold !important;
}

.kw-content-select-new .dx-button-text {
  color: #2C3756 !important;
}

.kw-content-select-new .dx-list-item-content {
  color: #2C3756 !important;
}

.kw-content-select-new .dx-list-item-icon-container i {
  color: #2C3756 !important;
}

.kw-content-select-new .kw-content-col-item-text > div:hover {
  background-color: rgba(217, 217, 217, 0) !important;
}

.kw-content-select-new .kw-content-col-item-text>div:focus {
  background-color: rgba(217, 217, 217, 0) !important;
}
</style>