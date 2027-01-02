import { mount } from '@vue/test-utils'
import { describe, expect, it } from 'vitest'
import { i18n } from '@/i18n'
import LocationField from './LocationField.vue'
import MapBox from './MapBox.vue'

describe('LocationField', () => {
  it("annonce le serveur de cartes avant tout envoi, et n'affiche rien sans accord", () => {
    const wrapper = mount(LocationField, { props: { modelValue: '45.9, 6.1' }, global: { plugins: [i18n] } })
    expect(wrapper.text()).toContain('tile.openstreetmap.org, qui recevra votre adresse IP')
    expect(wrapper.find('[role=region]').exists()).toBe(false)
    expect(wrapper.getComponent(MapBox).props('pins')).toMatchObject([{ latitude: 45.9, longitude: 6.1 }])
  })

  it('reporte dans le champ le point choisi sur la carte', async () => {
    const wrapper = mount(LocationField, { props: { modelValue: '' }, global: { plugins: [i18n] } })
    wrapper.getComponent(MapBox).vm.$emit('pick', { latitude: 45.5, longitude: 6 })
    expect(wrapper.emitted('update:modelValue')).toEqual([['45.5, 6']])
  })
})
