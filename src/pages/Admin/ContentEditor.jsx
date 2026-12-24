// src/pages/Admin/ContentEditor.jsx
import { useEffect, useMemo, useState } from 'react';
import { useNavigate, useSearchParams } from 'react-router-dom';
import { useAuth } from '../../context/useAuth';
import { useData } from '../../context/DataContext';
import { useToast } from '../../components/common/UI';
import EventReportForm from './EventReportForm';
import MoUReportForm from './MoUReportForm';
import NewsReportForm from './NewsReportForm';
import ContentTrendingForm from './ContentTrendingForm';
import AchievementsForm from './AchievementsForm';
import PatentsForm from './PatentsForm';
import PublicationsForm from './PublicationsForm';
import PlacementsForm from './PlacementsForm';
import StudentProjectsForm from './StudentProjectsForm';
import SubjectsForm from './SubjectsForm';
import { ArrowLeft, Calendar, Handshake, Newspaper, TrendingUp, MapPin, Globe, Building, Tag, ExternalLink, Play, Users, DollarSign } from 'lucide-react';
import { Award, FileText, BookOpen, Briefcase, Code, ClipboardList, User, CheckCircle } from 'lucide-react';
import styles from './ContentEditor.module.css';

const TYPE_LABELS = {
  Event:    'Event Report',
  MoU:      'MoU Report',
  News:     'News Article',
  Trending: 'Trending Content',
  Achievement: 'Achievement',
  Patent:      'Patent',
  Publication: 'Publication',
  Placement:   'Placement / Training',
  Project:     'Student Project',
  Subject:     'Subject / Syllabus',
};

const TYPE_OPTIONS = [
  { type: 'Event',    icon: Calendar,   color: '#DB2777', bg: '#FDF2F8', desc: 'Workshops, seminars, conferences, FDPs' },
  { type: 'MoU',      icon: Handshake,  color: '#0891B2', bg: '#ECFEFF', desc: 'Industry & academic partnerships' },
  { type: 'News',     icon: Newspaper,  color: '#0F766E', bg: '#F0FDFA', desc: 'Announcements, achievements, highlights' },
  { type: 'Trending', icon: TrendingUp, color: '#7C3AED', bg: '#F5F3FF', desc: 'Instagram reels & YouTube shorts' },
  { type: 'Achievement', icon: Award,     color: '#0EA5A4', bg: '#ECFEFF', desc: 'Student and faculty achievements with supporting documents' },
  { type: 'Patent',      icon: FileText,  color: '#7C3AED', bg: '#F5F3FF', desc: 'Patent records and documents' },
  { type: 'Publication', icon: BookOpen,  color: '#1E40AF', bg: '#EEF2FF', desc: 'Research publications and citations' },
  { type: 'Placement',   icon: Briefcase, color: '#DC2626', bg: '#FFEDEE', desc: 'Placement, internships and training outcomes' },
  { type: 'Project',     icon: Code,      color: '#2563EB', bg: '#EFF6FF', desc: 'Student project showcases and reports' },
  { type: 'Subject',     icon: ClipboardList, color: '#065F46', bg: '#ECFDF5', desc: 'Subjects, syllabus and resources' },
];

function TypePicker({ onSelect }) {
  return (
    <div className={styles.typePicker}>
      <div className={styles.typePill}>Department CMS Studio</div>
      <h2 className={styles.typePickerTitle}>Choose Your Content Format</h2>
      <p className={styles.typePickerSub}>Start from a structured template. Your draft auto-saves locally while you type.</p>
      <div className={styles.typeGrid}>
        {TYPE_OPTIONS.map(({ type, icon: Icon, color, bg, desc }) => (
          <button key={type} className={styles.typeCard} onClick={() => onSelect(type)}>
            <div className={styles.typeCardIcon} style={{ background: bg, color }}>
              <Icon size={28} />
            </div>
            <div className={styles.typeCardLabel}>{TYPE_LABELS[type]}</div>
            <div className={styles.typeCardDesc}>{desc}</div>
          </button>
        ))}
      </div>
    </div>
  );
}

/* ── Preview helpers ── */
function PreviewInfoRow({ label, value }) {
  if (!value) return null;
  return (
    <div className={styles.pvRow}>
      <span className={styles.pvLabel}>{label}</span>
      <span className={styles.pvValue}>{value}</span>
    </div>
  );
}

function PreviewSection({ title, accent, children }) {
  return (
    <div className={styles.pvSection} style={{ '--acc': accent || '#2563eb' }}>
      <div className={styles.pvSectionTitle}>{title}</div>
      <div className={styles.pvSectionBody}>{children}</div>
    </div>
  );
}

function StatusChip({ status }) {
  const map = {
    Published: { bg: '#dcfce7', color: '#15803d', dot: '#22c55e' },
    Approved:  { bg: '#dcfce7', color: '#15803d', dot: '#22c55e' },
    Draft:     { bg: '#f1f5f9', color: '#475569', dot: '#94a3b8' },
    Pending:   { bg: '#fef3c7', color: '#92400e', dot: '#f59e0b' },
  };
  const s = map[status] || map.Draft;
  return (
    <span className={styles.pvChip} style={{ background: s.bg, color: s.color }}>
      <span className={styles.pvChipDot} style={{ background: s.dot }} />
      {status}
    </span>
  );
}

function EventFullPreview({ d, meta }) {
  return (
    <>
      {(d.poster || d.images?.[0]?.url) && (
        <div className={styles.pvHero}>
          <img src={d.poster || d.images[0].url} alt={d.title} className={styles.pvHeroImg} />
          <div className={styles.pvHeroOverlay} />
        </div>
      )}
      <div className={styles.pvContent}>
        <div className={styles.pvTypeRow}>
          <span className={styles.pvTypeBadge} style={{ background: meta.bg, color: meta.color }}>
            <Calendar size={11} /> {d.eventType || 'Event'}
          </span>
          <StatusChip status={d.status || 'Draft'} />
        </div>
        <h2 className={styles.pvTitle}>{d.title || 'Event Title'}</h2>
        <div className={styles.pvMetaRow}>
          {d.fromDate && <span><Calendar size={12} /> {d.fromDate}{d.toDate ? ` → ${d.toDate}` : ''}</span>}
          {d.mode    && <span><Globe size={12} /> {d.mode}</span>}
          {d.venue   && <span><MapPin size={12} /> {d.venue}</span>}
          {d.department && <span><Building size={12} /> {d.department}</span>}
        </div>

        <PreviewSection title="Event Details" accent={meta.color}>
          <PreviewInfoRow label="Event ID"      value={d.eventId} />
          <PreviewInfoRow label="Duration"      value={d.duration} />
          <PreviewInfoRow label="Address"       value={d.address} />
          <PreviewInfoRow label="Collaboration" value={d.collaborationDept} />
          <PreviewInfoRow label="Reg. Link"     value={d.registrationLink} />
        </PreviewSection>

        {d.description && (
          <PreviewSection title="Description" accent={meta.color}>
            <div className={styles.pvRich} dangerouslySetInnerHTML={{ __html: d.description }} />
          </PreviewSection>
        )}

        {d.resourcePersons?.length > 0 && (
          <PreviewSection title={`Resource Persons (${d.resourcePersons.length})`} accent={meta.color}>
            {d.resourcePersons.map((rp, i) => (
              <div key={i} className={styles.pvPerson}>
                <div className={styles.pvPersonAvatar}><User size={14} /></div>
                <div>
                  <div className={styles.pvPersonName}>{rp.name}</div>
                  <div className={styles.pvPersonMeta}>
                    {rp.designation && <span>{rp.designation}</span>}
                    {rp.institute   && <span>{rp.institute}</span>}
                    {rp.experience  && <span>{rp.experience} yrs</span>}
                  </div>
                </div>
              </div>
            ))}
          </PreviewSection>
        )}

        {(d.participantTypes?.length > 0 || d.totalRegistered) && (
          <PreviewSection title="Participants" accent={meta.color}>
            {d.participantTypes?.length > 0 && <PreviewInfoRow label="Types" value={d.participantTypes.join(', ')} />}
            <PreviewInfoRow label="Registered" value={d.totalRegistered} />
            <PreviewInfoRow label="Attended"   value={d.totalAttended} />
          </PreviewSection>
        )}

        {d.outcome && (
          <PreviewSection title="Outcome / Summary" accent={meta.color}>
            <div className={styles.pvRich} dangerouslySetInnerHTML={{ __html: d.outcome }} />
          </PreviewSection>
        )}

        {d.coordinators?.length > 0 && (
          <PreviewSection title={`Coordinators (${d.coordinators.length})`} accent={meta.color}>
            {d.coordinators.map((c, i) => (
              <div key={i} className={styles.pvPerson}>
                <div className={styles.pvPersonAvatar}><User size={14} /></div>
                <div>
                  <div className={styles.pvPersonName}>{c.name}</div>
                  <div className={styles.pvPersonMeta}>
                    {c.email   && <span>{c.email}</span>}
                    {c.contact && <span>{c.contact}</span>}
                  </div>
                </div>
              </div>
            ))}
          </PreviewSection>
        )}

        {(d.approvedBudget || d.expenditure) && (
          <PreviewSection title="Budget" accent={meta.color}>
            <PreviewInfoRow label="Approved" value={d.approvedBudget ? `₹${d.approvedBudget}` : null} />
            <PreviewInfoRow label="Spent"    value={d.expenditure    ? `₹${d.expenditure}`    : null} />
            <PreviewInfoRow label="Sponsor"  value={d.sponsorOrg} />
            <PreviewInfoRow label="Sponsor ₹" value={d.sponsorAmount ? `₹${d.sponsorAmount}` : null} />
          </PreviewSection>
        )}

        {d.geoPhotos?.length > 0 && (
          <PreviewSection title={`Photos (${d.geoPhotos.length})`} accent={meta.color}>
            <div className={styles.pvGallery}>
              {d.geoPhotos.map((img, i) => <img key={i} src={img.url} alt="" className={styles.pvGalleryImg} />)}
            </div>
          </PreviewSection>
        )}

        {d.images?.length > 0 && (
          <PreviewSection title={`Gallery (${d.images.length})`} accent={meta.color}>
            <div className={styles.pvGallery}>
              {d.images.map((img, i) => <img key={i} src={img.url} alt="" className={styles.pvGalleryImg} />)}
            </div>
          </PreviewSection>
        )}

        {d.tags?.length > 0 && (
          <div className={styles.pvTags}>
            {d.tags.map(t => <span key={t} className={styles.pvTag}><Tag size={10} />{t}</span>)}
          </div>
        )}
      </div>
    </>
  );
}

function MoUFullPreview({ d, meta }) {
  return (
    <>
      {d.signingImages?.[0]?.url && (
        <div className={styles.pvHero}>
          <img src={d.signingImages[0].url} alt={d.title} className={styles.pvHeroImg} />
          <div className={styles.pvHeroOverlay} />
        </div>
      )}
      <div className={styles.pvContent}>
        <div className={styles.pvTypeRow}>
          <span className={styles.pvTypeBadge} style={{ background: meta.bg, color: meta.color }}>
            <Handshake size={11} /> MoU
          </span>
          <StatusChip status={d.status || 'Draft'} />
        </div>
        <h2 className={styles.pvTitle}>{d.title || 'MoU Title'}</h2>
        <div className={styles.pvMetaRow}>
          {d.partnerOrg && <span><Handshake size={12} /> {d.partnerOrg}</span>}
          {d.country    && <span><Globe size={12} /> {d.country}</span>}
          {d.orgType    && <span><Building size={12} /> {d.orgType}</span>}
          {d.startDate  && <span><Calendar size={12} /> {d.startDate}{d.endDate ? ` → ${d.endDate}` : ''}</span>}
        </div>

        <PreviewSection title="MoU Details" accent={meta.color}>
          <PreviewInfoRow label="MoU ID"     value={d.mouId} />
          <PreviewInfoRow label="Category"   value={d.mouCategory} />
          <PreviewInfoRow label="Duration"   value={d.duration} />
          <PreviewInfoRow label="Renewal"    value={d.renewalOption} />
          <PreviewInfoRow label="Department" value={d.department} />
        </PreviewSection>

        {d.purpose && (
          <PreviewSection title="Purpose" accent={meta.color}>
            <div className={styles.pvRich} dangerouslySetInnerHTML={{ __html: d.purpose }} />
          </PreviewSection>
        )}
        {d.scope && (
          <PreviewSection title="Scope" accent={meta.color}>
            <div className={styles.pvRich} dangerouslySetInnerHTML={{ __html: d.scope }} />
          </PreviewSection>
        )}
        {d.objectives && (
          <PreviewSection title="Objectives" accent={meta.color}>
            <div className={styles.pvRich} dangerouslySetInnerHTML={{ __html: d.objectives }} />
          </PreviewSection>
        )}

        {d.collabAreas?.length > 0 && (
          <PreviewSection title="Collaboration Areas" accent={meta.color}>
            <div className={styles.pvTags} style={{ padding: '8px 0 0' }}>
              {d.collabAreas.map(a => <span key={a} className={styles.pvTag}>{a}</span>)}
            </div>
          </PreviewSection>
        )}

        {(d.studentBenefits || d.facultyBenefits || d.expectedOutcomes) && (
          <PreviewSection title="Benefits & Outcomes" accent={meta.color}>
            {d.studentBenefits  && <><div className={styles.pvSubLabel}>Students</div><div className={styles.pvRich} dangerouslySetInnerHTML={{ __html: d.studentBenefits }} /></>}
            {d.facultyBenefits  && <><div className={styles.pvSubLabel}>Faculty</div><div className={styles.pvRich} dangerouslySetInnerHTML={{ __html: d.facultyBenefits }} /></>}
            {d.expectedOutcomes && <><div className={styles.pvSubLabel}>Expected Outcomes</div><div className={styles.pvRich} dangerouslySetInnerHTML={{ __html: d.expectedOutcomes }} /></>}
          </PreviewSection>
        )}

        {(d.internalCoordinators?.length > 0 || d.externalCoordinators?.length > 0) && (
          <PreviewSection title="Coordinators" accent={meta.color}>
            {d.internalCoordinators?.map((c, i) => (
              <div key={i} className={styles.pvPerson}>
                <div className={styles.pvPersonAvatar}><User size={14} /></div>
                <div>
                  <div className={styles.pvPersonName}>{c.name} <span className={styles.pvCoordBadge}>Internal</span></div>
                  <div className={styles.pvPersonMeta}>{c.email && <span>{c.email}</span>}</div>
                </div>
              </div>
            ))}
            {d.externalCoordinators?.map((c, i) => (
              <div key={i} className={styles.pvPerson}>
                <div className={styles.pvPersonAvatar}><User size={14} /></div>
                <div>
                  <div className={styles.pvPersonName}>{c.name} <span className={styles.pvCoordBadge} style={{ background: '#fef3c7', color: '#92400e' }}>External</span></div>
                  <div className={styles.pvPersonMeta}>{c.designation && <span>{c.designation}</span>}{c.email && <span>{c.email}</span>}</div>
                </div>
              </div>
            ))}
          </PreviewSection>
        )}

        {(d.activitiesConducted || d.studentsBenefited || d.internshipsProvided || d.jointEvents) && (
          <PreviewSection title="Implementation" accent={meta.color}>
            <PreviewInfoRow label="Activities"   value={d.activitiesConducted} />
            <PreviewInfoRow label="Students"      value={d.studentsBenefited} />
            <PreviewInfoRow label="Internships"   value={d.internshipsProvided} />
            <PreviewInfoRow label="Joint Events"  value={d.jointEvents} />
          </PreviewSection>
        )}

        {d.signingImages?.length > 0 && (
          <PreviewSection title={`Signing Images (${d.signingImages.length})`} accent={meta.color}>
            <div className={styles.pvGallery}>
              {d.signingImages.map((img, i) => <img key={i} src={img.url} alt="" className={styles.pvGalleryImg} />)}
            </div>
          </PreviewSection>
        )}
      </div>
    </>
  );
}

function NewsFullPreview({ d, meta }) {
  return (
    <>
      {d.coverImage && (
        <div className={styles.pvHero}>
          <img src={d.coverImage} alt={d.title} className={styles.pvHeroImg} />
          <div className={styles.pvHeroOverlay} />
        </div>
      )}
      <div className={styles.pvContent}>
        <div className={styles.pvTypeRow}>
          <span className={styles.pvTypeBadge} style={{ background: meta.bg, color: meta.color }}>
            <Newspaper size={11} /> {d.category || 'News'}
          </span>
          <StatusChip status={d.status || 'Draft'} />
          {d.featured === 'Yes' && <span className={styles.pvFeatured}>⭐ Featured</span>}
        </div>
        <h2 className={styles.pvTitle}>{d.title || 'News Title'}</h2>
        <div className={styles.pvMetaRow}>
          {d.date       && <span><Calendar size={12} /> {d.date}</span>}
          {d.department && <span><Building size={12} /> {d.department}</span>}
        </div>
        {d.summary && (
          <PreviewSection title="Summary" accent={meta.color}>
            <p className={styles.pvSummary}>{d.summary}</p>
          </PreviewSection>
        )}
        {d.fullContent && (
          <PreviewSection title="Full Article" accent={meta.color}>
            <div className={styles.pvRich} dangerouslySetInnerHTML={{ __html: d.fullContent }} />
          </PreviewSection>
        )}
        {d.gallery?.length > 0 && (
          <PreviewSection title={`Gallery (${d.gallery.length})`} accent={meta.color}>
            <div className={styles.pvGallery}>
              {d.gallery.map((img, i) => <img key={i} src={img.url} alt="" className={styles.pvGalleryImg} />)}
            </div>
          </PreviewSection>
        )}
        {d.tags?.length > 0 && (
          <div className={styles.pvTags}>
            {d.tags.map(t => <span key={t} className={styles.pvTag}><Tag size={10} />{t}</span>)}
          </div>
        )}
      </div>
    </>
  );
}

function GenericFullPreview({ d, meta, type }) {
  const Icon = meta?.icon;
  const title = d.title || d.programTitle || d.name || d.studentName || d.subjectName || `${TYPE_LABELS[type]}`;
  const skip = new Set(['id', '_id', 'type', 'status', 'createdAt', 'updatedAt', 'pdf', 'coverImage']);
  const entries = Object.entries(d).filter(([k, v]) => !skip.has(k) && v && typeof v !== 'object');

  return (
    <>
      <div className={styles.pvGenericHero} style={{ background: meta?.bg || '#f1f5f9' }}>
        {Icon && <Icon size={36} color={meta?.color || '#334155'} />}
      </div>
      <div className={styles.pvContent}>
        <div className={styles.pvTypeRow}>
          <span className={styles.pvTypeBadge} style={{ background: meta?.bg, color: meta?.color }}>
            {TYPE_LABELS[type]}
          </span>
          <StatusChip status={d.status || 'Draft'} />
        </div>
        <h2 className={styles.pvTitle}>{title}</h2>
        {(d.date || d.department) && (
          <div className={styles.pvMetaRow}>
            {d.date       && <span><Calendar size={12} /> {d.date}</span>}
            {d.department && <span><Building size={12} /> {d.department}</span>}
          </div>
        )}
        {entries.length > 0 && (
          <PreviewSection title="Details" accent={meta?.color}>
            {entries.map(([k, v]) => (
              <PreviewInfoRow
                key={k}
                label={k.replace(/([A-Z])/g, ' $1').replace(/^./, s => s.toUpperCase())}
                value={Array.isArray(v) ? v.join(', ') : String(v)}
              />
            ))}
          </PreviewSection>
        )}
      </div>
    </>
  );
}

function PreviewPanel({ type, data }) {
  const meta = TYPE_OPTIONS.find((opt) => opt.type === type);

  if (!type) {
    return (
      <aside className={styles.previewPane}>
        <div className={styles.previewHeader}>
          <h3>Live Preview</h3>
          <p>Choose a content type to begin</p>
        </div>
        <div className={styles.pvEmptyState}>
          <div className={styles.pvEmptyIcon}>👁</div>
          <p>Your content will be previewed here as you fill in the form.</p>
        </div>
      </aside>
    );
  }

  const d = data || {};

  return (
    <aside className={styles.previewPane}>
      <div className={styles.previewHeader}>
        <div className={styles.previewHeaderLeft}>
          <h3>Live Preview</h3>
          <p>Updates as you type</p>
        </div>
        {meta && (
          <span className={styles.pvLiveIndicator}>
            <span className={styles.pvLiveDot} /> Live
          </span>
        )}
      </div>
      <div className={styles.pvDoc}>
        {type === 'Event' ? <EventFullPreview d={d} meta={meta} /> :
         type === 'MoU'   ? <MoUFullPreview   d={d} meta={meta} /> :
         type === 'News'  ? <NewsFullPreview  d={d} meta={meta} /> :
         <GenericFullPreview d={d} meta={meta} type={type} />}
      </div>
    </aside>
  );
}

export default function ContentEditor() {
  const { user } = useAuth();
  const { 
    events, trending, achievements, patents, publications, placements, projects, subjects,
    addEvent, updateEvent, 
    addMou, updateMou,
    addNews, updateNews,
    addTrending, updateTrending,
    addAchievement, updateAchievement,
    addPatent, updatePatent,
    addPublication, updatePublication,
    addPlacement, updatePlacement,
    addProject, updateProject,
    addSubject, updateSubject
  } = useData();
  const navigate = useNavigate();
  const toast = useToast();
  const [searchParams, setSearchParams] = useSearchParams();

  const type   = searchParams.get('type');   // Event | MoU | News | Trending | null
  const itemId = searchParams.get('id');     // present when editing

  const [saving, setSaving] = useState(null);
  const [previewData, setPreviewData] = useState(null);

  // Find existing item if editing (compare as strings to handle number IDs from DB)
  const existing = useMemo(() => {
    if (!itemId || !type) return null;
    const match = (item) => String(item._id || item.id) === String(itemId);
    switch (type) {
      case 'Trending': return trending.find(match);
      case 'Event': case 'MoU': case 'News': return events.find(match);
      case 'Achievement': return achievements.find(match);
      case 'Patent': return patents.find(match);
      case 'Publication': return publications.find(match);
      case 'Placement': return placements.find(match);
      case 'Project': return projects.find(match);
      case 'Subject': return subjects.find(match);
      default: return null;
    }
  }, [itemId, type, trending, events, achievements, patents, publications, placements, projects, subjects]);

  const initial = useMemo(() => {
    return existing ? { ...existing } : { type, status: 'Draft', department: user?.department };
  }, [existing, type, user?.department]);

  useEffect(() => {
    setPreviewData(initial);
  }, [initial]);

  const handleSave = async (data) => {
    const isDraft = data.status === 'Draft';
    setSaving(isDraft ? 'draft' : 'publish');
    try {
      const finalStatus = isDraft
        ? 'Draft'
        : type === 'Trending' ? 'Published' : 'Approved';

      const saveData = {
        ...data,
        status: finalStatus,
        department: user?.role === 'ADMIN' ? (data.department || user?.department) : (user?.department || data.department),
        submittedBy: data.submittedBy || user?._id || user?.id,
      };

      // Dispatch to the correct API based on type
      switch (type) {
        case 'Trending':
          if (itemId) await updateTrending(itemId, saveData);
          else await addTrending(saveData);
          break;
        case 'Achievement':
          if (itemId) await updateAchievement(itemId, saveData);
          else await addAchievement(saveData);
          break;
        case 'Patent':
          if (itemId) await updatePatent(itemId, saveData);
          else await addPatent(saveData);
          break;
        case 'Publication':
          if (itemId) await updatePublication(itemId, saveData);
          else await addPublication(saveData);
          break;
        case 'Placement':
          if (itemId) await updatePlacement(itemId, saveData);
          else await addPlacement(saveData);
          break;
        case 'Project':
          if (itemId) await updateProject(itemId, saveData);
          else await addProject(saveData);
          break;
        case 'Subject':
          if (itemId) await updateSubject(itemId, saveData);
          else await addSubject(saveData);
          break;
        case 'MoU':
          if (itemId) await updateMou(itemId, saveData);
          else await addMou(saveData);
          break;
        case 'News':
          if (itemId) await updateNews(itemId, saveData);
          else await addNews(saveData);
          break;
        case 'Event':
          if (itemId) await updateEvent(itemId, saveData);
          else await addEvent(saveData);
          break;
        default:
          throw new Error('Unknown content type');
      }

      toast(
        itemId
          ? `${TYPE_LABELS[type]} updated successfully`
          : `${TYPE_LABELS[type]} ${isDraft ? 'saved as draft' : 'submitted successfully'}`,
        isDraft ? 'info' : 'success'
      );
      navigate('/content');
    } catch (e) {
      toast(e?.message || 'Failed to save. Please try again.', 'error');
    } finally {
      setSaving(null);
    }
  };

  const handleClose = () => navigate('/content');

  const resolvedPreviewData = useMemo(() => ({ ...initial, ...previewData, type }), [initial, previewData, type]);

  // No type selected yet — show picker
  if (!type) {
    return (
      <div className={styles.root}>
        <div className={styles.header}>
          <button className={styles.backBtn} onClick={handleClose}>
            <ArrowLeft size={16} /> Back to Content Studio
          </button>
          <div className={styles.headerInfo}>
            <h1 className={styles.title}>New Content</h1>
            <p className={styles.subtitle}>Select a content type to create</p>
          </div>
        </div>
        <TypePicker onSelect={t => setSearchParams({ type: t })} />
      </div>
    );
  }

  const formProps = { initial, onSave: handleSave, onClose: handleClose, saving, onPreviewChange: setPreviewData };

  return (
    <div className={styles.root}>
      <div className={styles.header}>
        <button className={styles.backBtn} onClick={() => itemId ? handleClose() : setSearchParams({})}>
          <ArrowLeft size={16} /> {itemId ? 'Back to Content Studio' : 'Back'}
        </button>
        <div className={styles.headerInfo}>
          <h1 className={styles.title}>
            {itemId ? `Edit ${TYPE_LABELS[type]}` : `New ${TYPE_LABELS[type]}`}
          </h1>
          <p className={styles.subtitle}>
            {itemId ? 'Update the details below and submit.' : 'Fill in the details below and submit.'}
          </p>
          <div className={styles.draftNote}>Session mode: unsaved content is not stored and will reset after restart.</div>
        </div>
      </div>

      <div className={styles.editorGrid}>
        <div className={styles.formWrap}>
          {type === 'Event'       && <EventReportForm    {...formProps} />}
          {type === 'MoU'         && <MoUReportForm      {...formProps} />}
          {type === 'News'        && <NewsReportForm      {...formProps} />}
          {type === 'Trending'    && <ContentTrendingForm {...formProps} />}
          {type === 'Achievement' && <AchievementsForm    {...formProps} />}
          {type === 'Patent'      && <PatentsForm         {...formProps} />}
          {type === 'Publication' && <PublicationsForm    {...formProps} />}
          {type === 'Placement'   && <PlacementsForm      {...formProps} />}
          {type === 'Project'     && <StudentProjectsForm {...formProps} />}
          {type === 'Subject'     && <SubjectsForm        {...formProps} />}
        </div>

        <PreviewPanel type={type} data={resolvedPreviewData} />
      </div>
    </div>
  );
}
