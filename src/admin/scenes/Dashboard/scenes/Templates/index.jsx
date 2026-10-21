import React, { useState, useContext } from 'react'
import { PopupContext } from '../../../../contexts/Popup'

const TEMPLATES = [
  {
    id: 'contact',
    title: 'Contact Form',
    description: 'A simple contact form with name, email, and message fields.',
    tags: ['Contact'],
    icon: '📧',
  },
  {
    id: 'contact-extended',
    title: 'Extended Contact Form',
    description: 'A simple contact form with name, email, and message fields.',
    tags: ['Contact'],
    icon: '📧',
  },
  {
    id: 'feedback',
    title: 'Feedback Form',
    description: 'Collect feedback from your users with this template.',
    tags: ['Survey'],
    icon: '📝',
  },
  {
    id: 'support',
    title: 'Support Request',
    description: 'Let users submit support requests easily.',
    tags: ['Support'],
    icon: '🛠️',
  },
  {
    id: 'customer-satisfaction-survey',
    title: 'Customer Satisfaction Survey',
    description: 'Collect customer feedback to improve your products and services.',
    tags: ['Survey'],
    icon: '📊',
  },
  {
    "id": "event-rsvp",
    "title": "Event RSVP Form",
    "description": "Let guests RSVP for events with contact info and attendance preferences.",
    "tags": ["Event"],
    "icon": "🎟️"
  }
]

const ALL_TAGS = Array.from(new Set(TEMPLATES.flatMap(t => t.tags)))

export default function Templates () {
  const [selectedTag, setSelectedTag] = useState('All')
  const { openPopup } = useContext(PopupContext)

  const filteredTemplates = selectedTag === 'All'
    ? TEMPLATES
    : TEMPLATES.filter(t => t.tags.includes(selectedTag))

  return (
    <div className="wrapper-content">
      <section className="title-page__section">
        <div className="title-page__item">
          <div className="top-title">
            Form Templates
          </div>
        </div>
      </section>
      <div style={{ margin: '32px 0 24px 0', display: 'flex', gap: 12, flexWrap: 'wrap' }}>
        <button
          className={`template-tag${selectedTag === 'All' ? ' template-tag_active' : ''}`}
          style={{
            border: 'none',
            background: selectedTag === 'All' ? '#fe544b' : '#f1f5f9',
            color: selectedTag === 'All' ? '#fff' : '#64748b',
            fontWeight: 600,
            fontSize: 15,
            borderRadius: 20,
            padding: '7px 22px',
            cursor: 'pointer',
            boxShadow: selectedTag === 'All' ? '0 2px 8px rgba(254,84,75,0.10)' : 'none',
            transition: 'all 0.15s',
            outline: 'none',
          }}
          onClick={() => setSelectedTag('All')}
        >All</button>
        {ALL_TAGS.map(tag => (
          <button
            key={tag}
            className={`template-tag${selectedTag === tag ? ' template-tag_active' : ''}`}
            style={{
              border: 'none',
              background: selectedTag === tag ? '#fe544b' : '#f1f5f9',
              color: selectedTag === tag ? '#fff' : '#64748b',
              fontWeight: 600,
              fontSize: 15,
              borderRadius: 20,
              padding: '7px 22px',
              cursor: 'pointer',
              boxShadow: selectedTag === tag ? '0 2px 8px rgba(254,84,75,0.10)' : 'none',
              transition: 'all 0.15s',
              outline: 'none',
            }}
            onClick={() => setSelectedTag(tag)}
          >{tag}</button>
        ))}

      </div>
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))', gap: 24 }}>
        {filteredTemplates.map(t => (
          <div
            key={t.id}
            className="template-tile"
            style={{
              width: 320,
              maxWidth: '100%',
              background: '#fff',
              borderRadius: 12,
              boxShadow: '0 2px 8px rgba(60,60,60,0.06)',
              padding: 28,
              display: 'flex',
              flexDirection: 'column',
              minHeight: 180,
              border: '1px solid #e3e8ee',
              cursor: 'pointer',
              transition: 'box-shadow 0.15s',
            }}
            onClick={() => openPopup({ type: 'create-form', alias: t.id, title: t.title })}
          >
            <div style={{ fontSize: 38, marginBottom: 12, textAlign: 'center' }}>{t.icon || '📄'}</div>
            <div style={{ fontWeight: 600, fontSize: 20, color: '#334155', marginBottom: 8 }}>{t.title}</div>
            <div style={{ color: '#64748b', fontSize: 15, marginBottom: 16 }}>{t.description}</div>
            <div style={{ marginTop: 'auto', display: 'flex', gap: 8, flexWrap: 'wrap' }}>
              {t.tags.map(tag => (
                <span key={tag} style={{
                  background: '#f1f5f9',
                  color: '#64748b',
                  fontSize: 13,
                  borderRadius: 6,
                  padding: '2px 10px',
                  fontWeight: 500,
                }}>{tag}</span>
              ))}
            </div>
          </div>
        ))}
      </div>
    </div>
  )
}