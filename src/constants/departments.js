// src/constants/departments.js
// Static fallback — runtime list is loaded from DB via DataContext.departments
// Only used as a last resort when context is unavailable.

export const DEPARTMENTS = [
  { code: 'AIML',      name: 'Computer Science & Engineering (AIML)' },
  { code: 'AI',        name: 'Computer Science & Engineering (AI)' },
  { code: 'CSE',       name: 'Computer Science & Engineering' },
  { code: 'DS',        name: 'Computer Science & Engineering (Data Science)' },
  { code: 'CS',        name: 'Computer Science & Engineering (Cyber Security)' },
  { code: 'CIVIL',     name: 'Civil Engineering' },
  { code: 'EEE',       name: 'Electrical & Electronics Engineering' },
  { code: 'ECE',       name: 'Electronics & Communication Engineering' },
  { code: 'MECH',      name: 'Mechanical Engineering' },
  { code: 'MCA',       name: 'Master of Computer Applications' },
  { code: 'MBA',       name: 'Master of Business Administration' },
  { code: 'BSH',       name: 'Basic Sciences & Humanities' },
  { code: 'CST',       name: 'Computer Science & Technology' },
  { code: 'PHYSICS',   name: 'Physics' },
  { code: 'MATHS',     name: 'Mathematics' },
  { code: 'CHEMISTRY', name: 'Chemistry' },
];

export const DEPARTMENT_CODES = DEPARTMENTS.map(d => d.code);

const EQUIVALENTS = {
  CSE: ['CSE', 'COMPUTER SCIENCE & ENGINEERING', 'COMPUTER SCIENCE AND ENGINEERING', 'COMPUTER SCIENCE', 'CS & E', 'DEPARTMENT OF COMPUTER SCIENCE & ENGINEERING'],
  CIVIL: ['CIVIL', 'CIVIL ENGINEERING', 'CIVIL AND ENVIRONMENTAL ENGINEERING', 'CE', 'DEPARTMENT OF CIVIL ENGINEERING'],
  EEE: ['EEE', 'ELECTRICAL & ELECTRONICS ENGINEERING', 'ELECTRICAL AND ELECTRONICS ENGINEERING', 'DEPARTMENT OF ELECTRICAL & ELECTRONICS ENGINEERING'],
  MECH: ['MECH', 'MECHANICAL ENGINEERING', 'ME', 'DEPARTMENT OF MECHANICAL ENGINEERING'],
  ECE: ['ECE', 'ELECTRONICS & COMMUNICATION ENGINEERING', 'ELECTRONICS AND COMMUNICATION ENGINEERING', 'DEPARTMENT OF ELECTRONICS & COMMUNICATION ENGINEERING'],
  AI: ['AI', 'ARTIFICIAL INTELLIGENCE', 'COMPUTER SCIENCE & ENGINEERING (AI)', 'COMPUTER SCIENCE AND ENGINEERING (AI)'],
  AIML: ['AIML', 'ARTIFICIAL INTELLIGENCE & MACHINE LEARNING', 'ARTIFICIAL INTELLIGENCE AND MACHINE LEARNING', 'COMPUTER SCIENCE & ENGINEERING (AIML)', 'COMPUTER SCIENCE AND ENGINEERING (AIML)'],
  DS: ['DS', 'DATA SCIENCE', 'COMPUTER SCIENCE & ENGINEERING (DATA SCIENCE)', 'COMPUTER SCIENCE AND ENGINEERING (DATA SCIENCE)', 'CSEDS'],
  CS: ['CS', 'CYBER SECURITY', 'COMPUTER SCIENCE & ENGINEERING (CYBER SECURITY)', 'COMPUTER SCIENCE AND ENGINEERING (CYBER SECURITY)', 'CSECS'],
  BSH: ['BSH', 'BASIC SCIENCES & HUMANITIES', 'BASIC SCIENCES AND HUMANITIES', 'BASIC SCIENCE & HUMANITIES', 'BS&H', 'DEPARTMENT OF BASIC SCIENCES & HUMANITIES', 'HUMANITIES', 'ENGLISH', 'DEPARTMENT OF HUMANITIES', 'DEPARTMENT OF ENGLISH', 'HUMANITIES AND SOCIAL SCIENCES', 'HUMANITIES HOD'],
  MCA: ['MCA', 'MASTER OF COMPUTER APPLICATIONS', 'MASTERS IN COMPUTER APPLICATIONS', 'COMPUTER APPLICATIONS', 'DEPARTMENT OF COMPUTER APPLICATIONS'],
  MBA: ['MBA', 'MASTER OF BUSINESS ADMINISTRATION', 'MASTERS IN BUSINESS ADMINISTRATION', 'MANAGEMENT STUDIES', 'DEPARTMENT OF MANAGEMENT STUDIES', 'MANAGEMENT'],
  CST: ['CST', 'COMPUTER SCIENCE & TECHNOLOGY', 'COMPUTER SCIENCE AND TECHNOLOGY', 'DEPARTMENT OF COMPUTER SCIENCE & TECHNOLOGY', 'COMPUTER SCIENCE & TECH'],
  PHYSICS: ['PHYSICS', 'DEPARTMENT OF PHYSICS', 'HOD-PHYSICS DEPARTMENT', 'PHYSICS DEPARTMENT'],
  MATHS: ['MATHS', 'MATHEMATICS', 'DEPARTMENT OF MATHEMATICS', 'DEPARTMENT OF MATHS', 'HOD-MATHEMATICS DEPARTMENT'],
  CHEMISTRY: ['CHEMISTRY', 'DEPARTMENT OF CHEMISTRY', 'HOD-CHEMISTRY DEPARTMENT', 'CHEMISTRY DEPARTMENT'],
};

export function matchDepartment(deptA, deptB) {
  if (!deptA || !deptB) return false;
  const a = String(deptA).trim().toUpperCase();
  const b = String(deptB).trim().toUpperCase();
  if (a === b) return true;

  // Normalized forms replacing & with AND and stripping "DEPARTMENT OF"
  const clean = (s) => s.replace(/&/g, 'AND').replace(/^DEPARTMENT\s+OF\s+/i, '').replace(/\s+/g, ' ').trim();
  const normA = clean(a);
  const normB = clean(b);
  if (normA === normB) return true;

  for (const list of Object.values(EQUIVALENTS)) {
    const normList = list.map(clean);
    const inA = list.includes(a) || normList.includes(normA);
    const inB = list.includes(b) || normList.includes(normB);
    if (inA && inB) {
      return true;
    }
  }

  return false;
}
