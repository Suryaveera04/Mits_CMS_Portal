// src/pages/Admin/ContentTrendingForm.jsx
import { useState, useEffect } from 'react';
import { useAuth } from '../../context/useAuth';
import { Button, FormField, Input } from '../../components/common/UI';
import ImageUploader from '../../components/common/ImageUploader';
import { Save, Send, Play, AlertCircle } from 'lucide-react';
import styles from './ContentTrendingForm.module.css';

export default function ContentTrendingForm({ initial, onSave, onClose, saving }) {
  const [form, setForm] = useState({
    title: '',
    reelUrl: '',
    date: '',
    coverImage: null,
    ...initial,
  });

  const [errors, setErrors] = useState([]);
  const set = (k, v) => { setErrors([]); setForm(prev => ({ ...prev, [k]: v })); };

  function validate(forSubmit) {
    const errs = [];
    if (!form.title?.trim()) errs.push('Title is required');
    if (forSubmit && !form.reelUrl?.trim()) errs.push('Reel URL is required');
    return errs;
  }

  return (
    <div className={styles.root}>
      <div className={styles.grid}>
        {/* Left — form fields */}
        <div className={styles.fields}>
          <FormField label="Title *">
            <Input
              value={form.title}
              onChange={e => set('title', e.target.value)}
              placeholder="Trending content title…"
            />
          </FormField>

          <FormField label="Reel URL (Instagram / YouTube Shorts) *">
            <Input
              value={form.reelUrl || ''}
              onChange={e => set('reelUrl', e.target.value)}
              placeholder="https://www.instagram.com/reel/…"
            />
          </FormField>

          <FormField label="Date">
            <Input
              type="date"
              value={form.date || ''}
              onChange={e => set('date', e.target.value)}
            />
          </FormField>

          <FormField label="Cover Image (Portrait 9:16 — e.g. 1080×1920)">
            <ImageUploader
              images={form.coverImage ? [{ id: 'cover', url: form.coverImage }] : []}
              onChange={imgs => set('coverImage', imgs[0]?.url || null)}
              multiple={false}
            />
            <p className={styles.hint}>⚠ Must be portrait (9:16). Recommended: 1080×1920px</p>
          </FormField>
        </div>

        {/* Right — live preview */}
        <div className={styles.preview}>
          <p className={styles.previewLabel}>Live Preview</p>
          <div className={styles.previewCard}>
            {form.coverImage
              ? <img src={form.coverImage} alt="Preview" className={styles.previewImg} />
              : <div className={styles.previewPlaceholder}><Play size={36} color="white" /></div>
            }
            <div className={styles.previewOverlay}><Play size={28} color="white" /></div>
            <div className={styles.previewInfo}>
              <p className={styles.previewTitle}>{form.title || 'Title will appear here'}</p>
              {form.date && <p className={styles.previewDate}>{form.date}</p>}
            </div>
          </div>
          {form.reelUrl && (
            <a href={form.reelUrl} target="_blank" rel="noopener noreferrer" className={styles.reelLink}>
              Open Reel ↗
            </a>
          )}
        </div>
      </div>

      {errors.length > 0 && (
        <div style={{ margin: '12px 0', padding: '12px 14px', background: '#FEF2F2', border: '1px solid #FECACA', borderLeft: '4px solid #EF4444', borderRadius: '8px' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: 6, fontWeight: 700, color: '#DC2626', marginBottom: 6 }}>
            <AlertCircle size={15} /> Please fix the following errors
          </div>
          <ul style={{ margin: 0, paddingLeft: 18, display: 'flex', flexDirection: 'column', gap: 3 }}>
            {errors.map((e, i) => <li key={i} style={{ fontSize: 13, color: '#B91C1C' }}>{e}</li>)}
          </ul>
        </div>
      )}
      <div className={styles.actions}>
        <Button variant="secondary" onClick={onClose} disabled={!!saving}>Cancel</Button>
        <Button
          variant="secondary"
          icon={Save}
          loading={saving === 'draft'}
          disabled={!!saving}
          onClick={() => { const errs = validate(false); if (errs.length) { setErrors(errs); return; } onSave({ ...form, status: 'Draft', submittedBy: (user?._id || user?.id) }); }}
        >
          Save Draft
        </Button>
        <Button
          icon={Send}
          loading={saving === 'publish'}
          disabled={!!saving}
          onClick={() => { const errs = validate(true); if (errs.length) { setErrors(errs); return; } onSave({ ...form, status: 'Published', submittedBy: (user?._id || user?.id) }); }}
        >
          Submit
        </Button>
      </div>
    </div>
  );
}
